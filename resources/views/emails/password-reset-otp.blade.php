<!-- resources/views/emails/password-reset-otp.blade.php -->
<!DOCTYPE html>
<html>

<body style="font-family: Arial, sans-serif; background:#F7F8FA; padding:24px;">
    <div style="max-width:480px;margin:0 auto;background:#fff;border-radius:8px;padding:24px;">
        <h2 style="color:#1A2456;">Streamlined Agent Money Management</h2>
        <p>Umeomba kubadilisha password yako. Tumia namba ifuatayo kuthibitisha:</p>
        <div style="font-size:28px;font-weight:bold;letter-spacing:6px;color:#1A2456;text-align:center;padding:16px 0;">
            {{ $otp }}
        </div>
        <p style="color:#6B7280;font-size:13px;">
            Namba hii itaisha muda baada ya dakika 10. Kama hukuomba hii, puuza email hii.
        </p>
    </div>
</body>

</html>