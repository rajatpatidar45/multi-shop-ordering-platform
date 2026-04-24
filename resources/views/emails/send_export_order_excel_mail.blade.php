<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Export Ready</title>
</head>
<body style="margin:0;padding:24px;font-family:Arial,sans-serif;background:#f7f7f7;color:#1f2937;">
    <div style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #e5e7eb;border-radius:8px;padding:24px;">
        <h2 style="margin:0 0 12px;font-size:20px;line-height:1.4;">Your order export is ready</h2>
        <p style="margin:0 0 12px;font-size:14px;line-height:1.6;">
            Click the button below to download the Excel file.
        </p>
        <p style="margin:0 0 20px;font-size:13px;line-height:1.6;color:#4b5563;">
            This download link expires in 24 hours and the file is removed after download.
        </p>
        <a href="{{ $link }}"
           style="display:inline-block;padding:10px 16px;background:#2563eb;color:#ffffff;text-decoration:none;border-radius:6px;font-size:14px;">
            Download Excel
        </a>
    </div>
</body>
</html>
