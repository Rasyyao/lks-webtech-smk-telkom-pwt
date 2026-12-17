<?php

namespace Tests\Unit;

use App\Support\UploadDiagnostics;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class UploadDiagnosticsTest extends TestCase
{
    public function test_describes_php_upload_error_codes_clearly(): void
    {
        $iniMsg = UploadDiagnostics::describeError('Soal & Design PDF', UPLOAD_ERR_INI_SIZE, 'soal.pdf');
        $this->assertStringContainsString('Soal & Design PDF (soal.pdf)', $iniMsg);
        $this->assertStringContainsString('upload_max_filesize', $iniMsg);
        $this->assertStringContainsString('post_max_size', $iniMsg);

        $partialMsg = UploadDiagnostics::describeError('Media Package ZIP', UPLOAD_ERR_PARTIAL, 'media.zip');
        $this->assertStringContainsString('UPLOAD_ERR_PARTIAL', $partialMsg);

        $tmpMsg = UploadDiagnostics::describeError('Database Dump', UPLOAD_ERR_NO_TMP_DIR);
        $this->assertStringContainsString('UPLOAD_ERR_NO_TMP_DIR', $tmpMsg);
    }

    public function test_assert_uploads_succeeded_throws_detailed_validation_error_on_invalid_file(): void
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'lks_up_');
        file_put_contents($tmpPath, 'pdf-content');

        try {
            $failedFile = new UploadedFile($tmpPath, 'big-soal.pdf', 'application/pdf', UPLOAD_ERR_INI_SIZE, false);
            $request = Request::create('/admin/modules', 'POST', [], [], ['soal_file' => $failedFile]);

            try {
                UploadDiagnostics::assertUploadsSucceeded($request, ['soal_file' => 'Soal & Design PDF']);
                $this->fail('Expected ValidationException was not thrown.');
            } catch (ValidationException $e) {
                $message = $e->errors()['soal_file'][0] ?? '';
                $this->assertStringContainsString('big-soal.pdf', $message);
                $this->assertStringContainsString('upload_max_filesize', $message);
            }
        } finally {
            @unlink($tmpPath);
        }
    }

    public function test_parses_ini_size_values(): void
    {
        $this->assertSame(2 * 1024 * 1024, UploadDiagnostics::parseIniBytes('2M'));
        $this->assertSame(128 * 1024 * 1024, UploadDiagnostics::parseIniBytes('128M'));
        $this->assertSame(512 * 1024, UploadDiagnostics::parseIniBytes('512K'));
        $this->assertSame(1024 * 1024 * 1024, UploadDiagnostics::parseIniBytes('1G'));
    }
}
