<?php
/**
 * Contact form handler. Validates server-side, stores the message and re-renders the
 * contact page with the success state.
 *
 * Messages are kept in storage/contact-messages.php. The first line of that file makes
 * PHP answer 404 with an empty body when somebody opens its URL in a browser, and stops
 * the compiler there, so nothing a visitor typed is ever read as code. To read the
 * messages, open the file over FTP or in the hosting file manager.
 *
 * On the live address every message is also mailed to contact.email (contact_notify in the
 * business block of app/data.php). 'notify' => true or false in the 'contact' block of
 * app/config.php overrides that; without it a local or preview copy never sends mail.
 */

if (!defined('HC_ROOT')) { http_response_code(404); exit; }

/**
 * Append one line to the message store. With no argument it only moves an old plain-text
 * log (storage/contact-messages.log, which the web server hands out to anyone who asks
 * for its URL) into the protected file and deletes it. index.php calls it on every
 * request, so the old file is gone with the first page view after a deploy.
 */
function hc_contact_store(string $line = ''): bool
{
    $dir  = HC_ROOT . '/storage';
    $new  = $dir . '/contact-messages.php';
    $old  = $dir . '/contact-messages.log';
    $head = "<?php http_response_code(404); exit; __halt_compiler(); ?>\n";

    $move = is_file($old) && filesize($old) > 0 && is_writable($old);
    if ($line === '' && !$move) return true;
    if (!is_dir($dir) && !@mkdir($dir, 0775, true)) return false;

    $text = (is_file($new) && filesize($new) > 0) ? '' : $head;
    if ($move) $text .= (string) file_get_contents($old);
    $text .= $line;
    if (@file_put_contents($new, $text, FILE_APPEND | LOCK_EX) === false) return false;
    if ($move && !@unlink($old)) @file_put_contents($old, '');   // cannot delete it: empty it
    return true;
}

/**
 * True when an address has no double quote, backslash, space or control character.
 * PHP's own e-mail filter is not enough for a value that ends up in a mail header: it
 * accepts a name in quotes with a line break in it ("a\<line feed>Bcc: ..."@example.com),
 * and that line break would start a header line of the sender's choosing.
 */
function hc_contact_plain_address(string $email): bool
{
    return $email !== '' && !preg_match('/[\x00-\x20\x7F"\\\\]/', $email);
}

/** Text for a mail header: the first $max characters, without control characters, as
 *  encoded words (RFC 2047) short enough that no header line passes 78 characters, so
 *  letters with diacritics arrive intact. */
function hc_contact_header_text(string $text, int $max): string
{
    $text  = trim((string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $text));
    $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);
    if ($chars === false) {                                            // not valid UTF-8
        $chars = str_split((string) preg_replace('/[^\x20-\x7E]/', '?', $text));
    }
    $words = [];
    $word  = '';
    foreach (array_slice($chars, 0, $max) as $ch) {
        if (strlen($word) + strlen($ch) > 39) { $words[] = $word; $word = ''; }
        $word .= $ch;
    }
    if ($word !== '') $words[] = $word;
    $out = [];
    foreach ($words as $w) $out[] = '=?UTF-8?B?' . base64_encode($w) . '?=';
    return implode("\r\n ", $out);
}

/** Mail one message to the studio. False when notifications are off (see the top of this
 *  file) or the mail could not be handed over. */
function hc_contact_notify(array $values): bool
{
    $config = Flight::get('hc.config');
    $to     = (string) ($config['contact']['email'] ?? '');
    $on     = $config['contact']['notify']
           ?? (!empty(Flight::get('hc.data')['business']['contact_notify']) && hc_on_canonical_host());
    if (!$on || $to === '' || !function_exists('mail')) return false;

    $host    = (string) preg_replace('/^www\./', '', strtolower((string) parse_url((string) ($config['base_url'] ?? ''), PHP_URL_HOST)));
    $subject = hc_contact_header_text('Poruka sa sajta: ' . $values['ime'], 70);
    $body    = 'Ime: ' . $values['ime'] . "\nE-mail: " . $values['email'] . "\nTelefon: " . $values['telefon']
             . "\n\n" . $values['poruka'] . "\n";
    $body    = (string) preg_replace('/\r\n|\r|\n/', "\r\n", $body);
    // Nothing a visitor typed goes into a header as it is: the name is encoded, the text
    // travels as base64 (which also keeps every line short, however long a paragraph is),
    // and the reply address is used only when it is a plain one.
    $reply   = hc_contact_plain_address((string) $values['email']) ? 'Reply-To: ' . $values['email'] . "\r\n" : '';
    $headers = 'From: HeartCore Studio <no-reply@' . ($host !== '' ? $host : 'localhost') . ">\r\n"
             . $reply
             . "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64";
    return (bool) @mail($to, $subject, chunk_split(base64_encode($body)), $headers);
}

function hc_handle_contact(): void
{
    $req = Flight::request();
    $in  = $req->data;

    $values = [
        'ime'     => trim((string) $in->ime),
        'email'   => trim((string) $in->email),
        'telefon' => trim((string) $in->telefon),
        'studio'  => (string) ($in->studio ?: 'vozdovac'),
        'poruka'  => trim((string) $in->poruka),
    ];

    // Honeypot - bots fill hidden fields.
    $trap = trim((string) $in->website);

    $errors = [];
    if ($values['ime'] === '')   $errors['ime'] = 'Unesite ime';
    if (!hc_contact_plain_address($values['email']) || !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Unesite ispravan e-mail';
    }
    if ($values['poruka'] === '') $errors['poruka'] = 'Unesite poruku';
    if (!in_array($values['studio'], ['vozdovac', 'dedinje', 'bilo-koji'], true)) {
        $values['studio'] = 'vozdovac';
    }

    $sent = false;
    if (!$errors && $trap === '') {
        $line = sprintf(
            "[%s] studio=%s ime=%s email=%s tel=%s :: %s\n",
            date('c'),
            $values['studio'],
            str_replace(["\r", "\n"], ' ', $values['ime']),
            str_replace(["\r", "\n"], ' ', $values['email']),
            str_replace(["\r", "\n"], ' ', $values['telefon']),
            str_replace(["\r", "\n"], ' ', $values['poruka'])
        );
        $stored = hc_contact_store($line);
        $mailed = hc_contact_notify($values);

        if ($stored || $mailed) {
            $sent = true;
            $values = []; // clear the form on success
        } else {
            // Nothing kept the message (storage/ is not writable): say so instead of thanking.
            $phone = (string) (Flight::get('hc.config')['contact']['phone_display'] ?? '');
            $errors['form'] = 'Poruka trenutno ne može da se pošalje.'
                            . ($phone !== '' ? ' Pozovite nas na ' . $phone . '.' : ' Pokušajte ponovo malo kasnije.');
        }
    }

    hc_render('kontakt', 'kontakt', [
        'robots' => 'noindex, follow',
    ], ['form' => ['values' => $values, 'errors' => $errors, 'sent' => $sent]]);
}
