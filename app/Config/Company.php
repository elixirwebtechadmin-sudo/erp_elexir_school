<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Details printed on subscription receipts. Fill these in, or set them in .env:
 *   company.gstin = 27ABCDE1234F1Z5
 *   company.paymentNote = "Bank: … · A/c … · IFSC … · UPI …"
 * Empty values are simply left off the receipt.
 */
class Company extends BaseConfig
{
    public string $name        = 'Elexirweb Tech';
    public string $tagline     = 'School ERP subscription';
    public string $gstin       = '';
    public string $address     = '';
    public string $email       = '';
    public string $paymentNote = '';
}
