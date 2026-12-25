<?php

namespace App\Support;

class MailDomain
{
    public function receivesMail(string $domain): bool
    {
        foreach (@dns_get_record($domain, DNS_MX) ?: [] as $record) {
            if (($record['target'] ?? '') !== '' && $record['target'] !== '.') {
                return true;
            }
        }

        return false;
    }
}
