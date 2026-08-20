<?php

namespace Tests\Unit;

use App\Utils\Formatter;

/**
 * Class FormatterTest
 * 
 * Pengujian unit untuk helper pemformatan jarak dan durasi.
 */
class FormatterTest
{
    public function testFormatDistance(): void
    {
        assert(Formatter::formatDistance(450.0) === '450 m', "Format meter harus '450 m'");
        assert(Formatter::formatDistance(1250.0) === '1.25 km', "Format km harus '1.25 km'");
        assert(Formatter::formatDistance(9880.0) === '9.88 km', "Format 9880 meter harus '9.88 km'");
    }

    public function testFormatDuration(): void
    {
        assert(Formatter::formatDuration(45.0) === '45 dtk', "Format detik harus '45 dtk'");
        assert(Formatter::formatDuration(120.0) === '2 mnt', "Format 120 detik harus '2 mnt'");
        assert(Formatter::formatDuration(3600.0) === '1 jam', "Format 3600 detik harus '1 jam'");
        assert(Formatter::formatDuration(5400.0) === '1 jam 30 mnt', "Format 5400 detik harus '1 jam 30 mnt'");
    }
}
