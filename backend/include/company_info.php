<?php

/**
 * Single source of truth for Explain Media Pvt. Ltd. / News4Nepal official registration details.
 */
class CompanyInfo
{
    public const BRAND_NAME       = 'News4Nepal';
    public const NAME             = 'Explain Media Pvt. Ltd.';
    public const NAME_NP          = 'एक्सप्लेन मिडिया प्रा. लि.';
    public const REG_NUMBER       = '403826/83/84';
    public const REG_NUMBER_NP    = '४०३८२६/८३/८४';
    public const REG_DATE_BS      = '2083-05-31 BS';
    public const REG_DATE_BS_NP   = '२०८३ भदौ ३१';
    public const REG_DATE_AD      = '16 September 2026';
    public const REG_OFFICE       = 'Office of the Company Registrar, Ministry of Industry, Commerce & Supplies, Government of Nepal';
    public const PAN_NUMBER       = '624722012';
    public const PAN_NUMBER_NP    = '६२४७२२०१२';
    public const TAX_OFFICE       = 'Inland Revenue Office, Birgunj';
    public const TAX_OFFICE_NP    = 'आन्तरिक राजस्व कार्यालय विरगंज';
    public const ADDRESS          = 'Ward No. 6, Birgunj Metropolitan City - 06, Parsa, Nepal';
    public const ADDRESS_SHORT    = 'Birgunj-06, Parsa, Nepal';
    public const ADDRESS_NP       = 'वार्ड नं. ६, वीरगञ्ज - ०६ महानगरपालिका, पर्सा';

    /**
     * Structured company registration key-value rows for About / legal cards.
     *
     * @return array<int, array{label: string, value: string}>
     */
    public static function registrationRows(): array
    {
        return [
            ['label' => 'Registered Company', 'value' => self::NAME . ' (' . self::NAME_NP . ')'],
            ['label' => 'Company Reg. No.', 'value' => self::REG_NUMBER . ' (' . self::REG_NUMBER_NP . ')'],
            ['label' => 'PAN Number', 'value' => self::PAN_NUMBER . ' (' . self::PAN_NUMBER_NP . ')'],
            ['label' => 'Registration Date', 'value' => self::REG_DATE_BS . ' (' . self::REG_DATE_AD . ')'],
            ['label' => 'Registered Office', 'value' => self::ADDRESS],
            ['label' => 'Company Registrar', 'value' => self::REG_OFFICE],
            ['label' => 'Tax Office', 'value' => self::TAX_OFFICE],
        ];
    }

    /**
     * Compact single-line registration summary for website footers.
     */
    public static function footerMetaLine(): string
    {
        return 'Reg. No: ' . self::REG_NUMBER
            . ' • PAN: ' . self::PAN_NUMBER
            . ' • ' . self::ADDRESS_SHORT;
    }

    /**
     * Render compact live contact info lines (address, phone, email) for footer brand blocks.
     *
     * @param array{email?: string, phone?: string, address?: string} $contact
     */
    public static function renderFooterContact(array $contact): string
    {
        $parts = [];
        $address = trim((string)($contact['address'] ?? ''));
        $phone   = trim((string)($contact['phone'] ?? ''));
        $email   = trim((string)($contact['email'] ?? ''));

        if ($address !== '') {
            $parts[] = '<span class="footer-contact-item">📍 ' . htmlspecialchars($address, ENT_QUOTES, 'UTF-8') . '</span>';
        }
        if ($phone !== '') {
            $telHref = preg_replace('/[^0-9+]/', '', $phone);
            $parts[] = '<a class="footer-contact-item" href="tel:' . htmlspecialchars($telHref ?: $phone, ENT_QUOTES, 'UTF-8') . '">📞 ' . htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') . '</a>';
        }
        if ($email !== '') {
            $parts[] = '<a class="footer-contact-item" href="mailto:' . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . '">✉️ ' . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . '</a>';
        }
        if (empty($parts)) {
            return '';
        }

        return '<div class="footer-contact-list">' . implode('', $parts) . '</div>';
    }
}
