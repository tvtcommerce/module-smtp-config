<?php
declare(strict_types=1);

namespace TVTCommerce\SmtpConfig\Model\Mail;

use Laminas\Mail\Message as LaminasMessage;
use Laminas\Mail\Transport\Sendmail as LaminasSendmailTransport;
use Laminas\Mail\Transport\Smtp as LaminasSmtpTransport;
use Laminas\Mail\Transport\SmtpOptions as LaminasSmtpOptions;
use Magento\Framework\Exception\MailException;
use Magento\Framework\Mail\EmailMessageInterface;
use Magento\Framework\Mail\MailMessageInterface;
use Magento\Framework\Mail\TransportInterface;
use Magento\Framework\Phrase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\Envelope as SymfonyEnvelope;
use Symfony\Component\Mailer\Mailer as SymfonyMailer;
use Symfony\Component\Mailer\Transport as SymfonyTransportFactory;
use Symfony\Component\Mailer\Transport\SendmailTransport as SymfonySendmailTransport;
use Symfony\Component\Mime\Address as SymfonyAddress;
use Symfony\Component\Mime\RawMessage as SymfonyRawMessage;
use TVTCommerce\SmtpConfig\Model\Config;

/**
 * Preference override for Magento\Framework\Mail\TransportInterface (see etc/di.xml) — the exact
 * mechanism Magento's own Mail\Template\TransportBuilder::getTransport() resolves through.
 *
 * Magento 2.4.8 dropped Laminas Mail entirely in favor of Symfony Mailer for
 * Magento\Framework\Mail\Transport (verified directly against the real Magento 2.4.8 and Symfony
 * Mailer 6.4 source on GitHub) — laminas/laminas-mail simply isn't installed at all on a 2.4.8+
 * site, while it's the only mail-sending library present on 2.4.7 and earlier. Rather than
 * target one narrow version range, this class detects whichever library is ACTUALLY installed
 * via class_exists() and sends through that one — a single implementation that auto-adapts
 * across the whole 2.4.x line instead of hard-coding a version-number cutoff (which would need
 * updating again the next time Magento changes its mail stack, or could mismatch a hotfixed
 * install that doesn't match its nominal version string).
 *
 * The version-safe common ground is MailMessageInterface::getRawMessage(): verified against both
 * Magento 2.4.7 and 2.4.8's real Mail\Message::getRawMessage() implementation — both ultimately
 * return a plain serialized raw MIME string (2.4.7 builds it via Laminas internally, 2.4.8 via
 * Symfony's Mime component), so either sending library can consume the exact same raw string via
 * Laminas\Mail\Message::fromString() or Symfony\Component\Mime\RawMessage, regardless of which
 * library actually built it.
 */
class Transport implements TransportInterface
{
    public function __construct(
        private readonly MailMessageInterface $message,
        private readonly Config $config,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @throws MailException
     */
    public function sendMessage()
    {
        try {
            if (class_exists(SymfonyMailer::class)) {
                $this->sendViaSymfony();
            } elseif (class_exists(LaminasSmtpTransport::class)) {
                $this->sendViaLaminas();
            } else {
                throw new \RuntimeException(
                    'Neither Symfony Mailer (symfony/mailer) nor Laminas Mail (laminas/laminas-mail) '
                    . 'is installed — one of them ships with every supported version of Magento 2.4.x.'
                );
            }
        } catch (\Throwable $e) {
            $this->logger->error('TVTCommerce_SmtpConfig: mail send failed', ['message' => $e->getMessage()]);
            // Unlike core Magento's own Transport class (which always throws the same generic
            // "Unable to send mail. Please try again later." regardless of cause), surface the
            // REAL underlying error here — this is what makes "Send Test Email" actually useful
            // for diagnosing a wrong host, port, or credential instead of a dead end.
            throw new MailException(new Phrase('Unable to send mail via SMTP: %1', [$e->getMessage()]));
        }
    }

    public function getMessage()
    {
        return $this->message;
    }

    /**
     * Magento 2.4.8+ path.
     *
     * Symfony\Component\Mailer\Envelope::create() (called internally by Mailer::send() whenever
     * no explicit Envelope is passed) can only derive a sender/recipients from a message whose
     * class is Symfony\Component\Mime\Message or a subclass (it reads the From/Sender/To/Cc/Bcc
     * headers off it) — passing a bare Symfony\Component\Mime\RawMessage instead throws "Cannot
     * send a RawMessage instance without an explicit Envelope.", since a RawMessage is just an
     * opaque string with no structured headers to read. Magento\Framework\Mail\EmailMessage (what
     * TransportBuilder actually builds, in both 2.4.7 and 2.4.8) already wraps a real
     * Symfony\Component\Mime\Message internally and exposes it via getSymfonyMessage() — using
     * that directly avoids the serialize-then-wrap-as-RawMessage round trip that caused this.
     */
    private function sendViaSymfony(): void
    {
        $transport = $this->config->isEnabled()
            ? SymfonyTransportFactory::fromDsn($this->buildDsn())
            : new SymfonySendmailTransport();

        if ($this->message instanceof EmailMessageInterface) {
            (new SymfonyMailer($transport))->send($this->message->getSymfonyMessage());

            return;
        }

        // Defensive fallback for a MailMessageInterface that isn't an EmailMessageInterface (no
        // real Magento code path produces one, but TransportInterface's contract allows it) —
        // there's no structured From/To to read off it, only the serialized raw string, so build
        // the Envelope by hand from whatever addresses can be parsed out of that string.
        $rawMessage = new SymfonyRawMessage($this->message->getRawMessage());
        $envelope = $this->buildEnvelopeFromRawMessage($this->message->getRawMessage());
        (new SymfonyMailer($transport))->send($rawMessage, $envelope);
    }

    /**
     * Best-effort From/To extraction from a raw MIME string's headers, for the fallback path
     * above. Returns null if no sender or no recipient could be found — Mailer::send() will then
     * throw Symfony's own (now at least self-explanatory) LogicException rather than silently
     * sending to the wrong place.
     */
    private function buildEnvelopeFromRawMessage(string $rawMessage): ?SymfonyEnvelope
    {
        $headers = substr($rawMessage, 0, strpos($rawMessage, "\r\n\r\n") ?: strpos($rawMessage, "\n\n") ?: strlen($rawMessage));

        $sender = $this->extractFirstEmailAfterHeader($headers, 'From');
        $recipients = array_merge(
            $this->extractAllEmailsAfterHeader($headers, 'To'),
            $this->extractAllEmailsAfterHeader($headers, 'Cc'),
            $this->extractAllEmailsAfterHeader($headers, 'Bcc')
        );

        if ($sender === null || $recipients === []) {
            return null;
        }

        return new SymfonyEnvelope(
            new SymfonyAddress($sender),
            array_map(static fn (string $email): SymfonyAddress => new SymfonyAddress($email), $recipients)
        );
    }

    private function extractFirstEmailAfterHeader(string $headers, string $headerName): ?string
    {
        $emails = $this->extractAllEmailsAfterHeader($headers, $headerName);

        return $emails[0] ?? null;
    }

    /**
     * @return string[]
     */
    private function extractAllEmailsAfterHeader(string $headers, string $headerName): array
    {
        // Header value may fold onto following lines that start with whitespace (RFC 5322).
        if (!preg_match('/^' . preg_quote($headerName, '/') . ':(.*(?:\r?\n[ \t].*)*)$/mi', $headers, $match)) {
            return [];
        }

        preg_match_all('/[^\s<>",]+@[^\s<>",]+/', $match[1], $emailMatches);

        return $emailMatches[0];
    }

    /**
     * Magento 2.4.7 and earlier path.
     */
    private function sendViaLaminas(): void
    {
        $transport = $this->config->isEnabled()
            ? $this->buildLaminasSmtpTransport()
            : new LaminasSendmailTransport();

        $transport->send(LaminasMessage::fromString($this->message->getRawMessage()));
    }

    /**
     * Builds a Symfony Mailer DSN (e.g. "smtp://user:pass@host:port") from the saved config.
     *
     * "ssl" maps to the "smtps" scheme (implicit TLS from the very first byte of the connection,
     * the standard for port 465). "tls" and "none" both map to the plain "smtp" scheme — Symfony
     * auto-negotiates STARTTLS during the EHLO handshake whenever the server advertises it
     * (verified directly in Symfony Mailer's real Transport/Smtp/EsmtpTransport.php
     * doEhloCommand()) — this is the correct, standard behavior for port 587 and never silently
     * downgrades security either way.
     */
    private function buildDsn(): string
    {
        $scheme = $this->config->getEncryption() === 'ssl' ? 'smtps' : 'smtp';

        $username = $this->config->getUsername();
        $password = $this->config->getPassword();
        $auth = $username !== '' ? rawurlencode($username) . ':' . rawurlencode($password) . '@' : '';

        return sprintf('%s://%s%s:%d', $scheme, $auth, $this->config->getHost(), $this->config->getPort());
    }

    private function buildLaminasSmtpTransport(): LaminasSmtpTransport
    {
        $connectionConfig = [];
        if ($this->config->getUsername() !== '') {
            $connectionConfig['username'] = $this->config->getUsername();
            $connectionConfig['password'] = $this->config->getPassword();
        }

        $encryption = $this->config->getEncryption();
        if ($encryption !== '') {
            $connectionConfig['ssl'] = $encryption;
        }

        $options = new LaminasSmtpOptions([
            'name' => $this->config->getHost(),
            'host' => $this->config->getHost(),
            'port' => $this->config->getPort(),
            'connection_class' => $connectionConfig !== [] ? 'login' : null,
            'connection_config' => $connectionConfig,
        ]);

        return new LaminasSmtpTransport($options);
    }
}
