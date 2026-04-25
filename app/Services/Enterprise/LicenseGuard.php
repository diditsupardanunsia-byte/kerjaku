<?php

namespace App\Services\Enterprise;

/**
 * Enterprise Core Secured (Bypassed)
 * (c) RiprLutuk - Modified for Unlimited License
 */
class LicenseGuard
{
    /**
     * Check if the application has a valid enterprise license.
     * Always returns true for unlimited access.
     *
     * @return bool
     */
    public static function hasValidLicense()
    {
        return true;
    }

    /**
     * Check the license integrity.
     * 
     * @return bool
     */
    public static function check()
    {
        return true;
    }

    /**
     * Get the license information for display in settings.
     *
     * @return array
     */
    public static function getLicenseInfo()
    {
        return [
            'client' => 'Enterprise Unlimited (Unlocked)',
            'license_key' => 'UNLIMITED-FULL-ACCESS-BYPASS',
            'expires_at' => '9999-12-31 23:59:59',
            'status' => 'active',
            'features' => ['payroll', 'attendance_gps', 'face_id', 'kpi_enterprise', 'audit_log'],
        ];
    }

    /**
     * Clear the license cache.
     * Stubbed as no cache is needed for static bypass.
     *
     * @return void
     */
    public static function clearLicenseCache()
    {
        // No-op for bypassed version
    }
}
