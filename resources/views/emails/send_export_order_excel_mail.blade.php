<body style="margin: 0; padding: 0; font-family: Arial, Helvetica, sans-serif; background-color: #e8ecf1; min-height: 100vh; display: flex; align-items: center; justify-content: center;"> 
    <div style="max-width: 500px; width: 90%; background-color: #ffffff; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); overflow: hidden; margin: 20px;">
        
        <!-- Header -->
        <div style="padding: 40px 40px 20px 40px; text-align: center; border-bottom: 1px solid #f0f0f0;">
            <h1 style="margin: 0 0 8px 0; font-size: 22px; font-weight: 700; color: #1a1a1a; letter-spacing: -0.3px; text-align: center;">
                {{ config('app.name') }}
            </h1>
            <p style="margin: 0; font-size: 14px; color: #6b7280; text-align: center;">
                Veilige toegang met uw medialink
            </p>
        </div>
        
        <!-- Content -->
        <div style="padding: 30px 40px 40px 40px;">
            <p style="margin: 0 0 20px 0; font-size: 16px;">
                <strong style="color: #1a1a1a;"> Hallo {{ $name ?? '' }},</strong>
            </p>
            
            <p style="margin: 0 0 25px 0; font-size: 14px; color: #1a1a1a; line-height: 1.6;">
               <!-- Welkom bij Jumbo-Klanten Festival.<br> -->
                Bedankt voor uw verbinding. Hier is uw medialink.<br>
                Vind hier het geëxporteerde bestand
            </p>
            
            <!-- Download Section -->
            <div style="text-align: center; margin: 30px 0;">
                <a href="{{ $link }}"
                   style="display: inline-block; padding: 14px 28px; background-color: #1a1a1a; color: #ffffff; text-decoration: none; border-radius: 8px; font-weight: 600; font-size: 15px; letter-spacing: 0.3px; transition: all 0.3s ease;">
                    Mediabestand downloaden
                </a>
            </div>
            
            <p style="margin: 20px 0 0 0; font-size: 14px; line-height: 20px;">
                <strong style="color: #1a1a1a;">Tot snel!<br></strong>
            </p>
        </div>
        
        <!-- Footer -->
        <div style="padding: 20px 40px; text-align: center; background-color: #f9fafb; border-top: 1px solid #f0f0f0;">
            <p style="margin: 0; font-size: 12px; color: #9ca3af; text-align: center;">
                © 2025 {{ config('app.name') }}. All rights reserved.
            </p>
        </div>
        
    </div>
    
</body>