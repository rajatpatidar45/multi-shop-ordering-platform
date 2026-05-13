<?php

namespace Database\Seeders;

use App\Models\ValidationMessage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class ValidationMessageSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (! Schema::hasTable('validation_messages')) {
            return;
        }

        $messages = [
            ['field' => 'customer_name', 'rule' => 'required', 'message' => 'Naam is verplicht.', 'original_message' => 'Customer name is required.', 'pages' => 'checkout'],
            ['field' => 'customer_name', 'rule' => 'string', 'message' => 'Naam moet een geldige tekstwaarde zijn.', 'original_message' => 'Customer name must be a valid text value.', 'pages' => 'checkout'],
            ['field' => 'customer_name', 'rule' => 'max', 'message' => 'Naam mag niet langer zijn dan 255 tekens.', 'original_message' => 'Customer name may not be greater than 255 characters.', 'pages' => 'checkout'],
            ['field' => 'customer_email', 'rule' => 'required', 'message' => 'E-mailadres is verplicht.', 'original_message' => 'Customer email is required.', 'pages' => 'checkout'],
            ['field' => 'customer_email', 'rule' => 'email', 'message' => 'E-mailadres moet een geldig e-mailadres zijn.', 'original_message' => 'Customer email must be a valid email address.', 'pages' => 'checkout'],
            ['field' => 'customer_email', 'rule' => 'max', 'message' => 'E-mailadres mag niet langer zijn dan 255 tekens.', 'original_message' => 'Customer email may not be greater than 255 characters.', 'pages' => 'checkout'],
            ['field' => 'customer_phone', 'rule' => 'required', 'message' => 'Telefoonnummer is verplicht.', 'original_message' => 'Customer phone is required.', 'pages' => 'checkout'],
            ['field' => 'customer_phone', 'rule' => 'string', 'message' => 'Telefoonnummer moet een geldige tekstwaarde zijn.', 'original_message' => 'Customer phone must be a valid text value.', 'pages' => 'checkout'],
            ['field' => 'customer_phone', 'rule' => 'max', 'message' => 'Telefoonnummer mag niet langer zijn dan 50 tekens.', 'original_message' => 'Customer phone may not be greater than 50 characters.', 'pages' => 'checkout'],
            ['field' => 'pickup_date', 'rule' => 'required', 'message' => 'Kies een ophaaldatum.', 'original_message' => 'Pickup date is required.', 'pages' => 'checkout'],
            ['field' => 'pickup_date', 'rule' => 'string', 'message' => 'Ophaaldatum moet een geldige tekstwaarde zijn.', 'original_message' => 'Pickup date must be a valid text value.', 'pages' => 'checkout'],
            ['field' => 'pickup_time', 'rule' => 'required', 'message' => 'Kies een afhaaltijdstip.', 'original_message' => 'Pickup time is required.', 'pages' => 'checkout'],
            ['field' => 'pickup_time', 'rule' => 'string', 'message' => 'Afhaaltijdstip moet een geldige tekstwaarde zijn.', 'original_message' => 'Pickup time must be a valid text value.', 'pages' => 'checkout'],
            ['field' => 'rent_start_date', 'rule' => 'required', 'message' => 'Kies een startdatum voor de huurperiode.', 'original_message' => 'The rent start date field is required.', 'pages' => 'checkout'],
            ['field' => 'rent_end_date', 'rule' => 'required', 'message' => 'Kies een einddatum voor de huurperiode.', 'original_message' => 'The rent end date field is required.', 'pages' => 'checkout'],
            ['field' => 'turnstile_token', 'rule' => 'required', 'message' => 'Bevestig dat je geen robot bent.', 'original_message' => 'Please verify that you are not a robot.', 'pages' => 'checkout'],
            ['field' => 'turnstile_token', 'rule' => 'string', 'message' => 'Ongeldige bot verificatie token.', 'original_message' => 'Invalid bot verification token.', 'pages' => 'checkout'],
            ['field' => 'turnstile_token', 'rule' => 'turnstile', 'message' => 'Bot verificatie is mislukt. Probeer opnieuw.', 'original_message' => 'Turnstile verification failed. Please try again.', 'pages' => 'checkout'],
            ['field' => 'items', 'rule' => 'required', 'message' => 'Minstens één item is verplicht.', 'original_message' => 'At least one item is required.', 'pages' => 'checkout'],
            ['field' => 'items', 'rule' => 'array', 'message' => 'Items moeten een geldige lijst zijn.', 'original_message' => 'Items must be a valid array.', 'pages' => 'checkout'],
            ['field' => 'items', 'rule' => 'min', 'message' => 'Selecteer minstens één item.', 'original_message' => 'At least one item must be selected.', 'pages' => 'checkout'],
            ['field' => 'items.*.product_id', 'rule' => 'required', 'message' => 'Product-id is verplicht voor elk item.', 'original_message' => 'Product id is required for each item.', 'pages' => 'checkout'],
            ['field' => 'items.*.product_id', 'rule' => 'integer', 'message' => 'Product-id moet een geheel getal zijn.', 'original_message' => 'Product id must be an integer.', 'pages' => 'checkout'],
            ['field' => 'items.*.product_id', 'rule' => 'exists', 'message' => 'Geselecteerd product is ongeldig.', 'original_message' => 'Selected product is invalid.', 'pages' => 'checkout'],
            ['field' => 'items.*.product_id', 'rule' => 'string', 'message' => 'Product-id moet een geldige tekstwaarde zijn.', 'original_message' => 'Product id must be a string.', 'pages' => 'checkout'],
            ['field' => 'items.*.quantity', 'rule' => 'required', 'message' => 'Aantal is verplicht voor elk item.', 'original_message' => 'Quantity is required for each item.', 'pages' => 'checkout'],
            ['field' => 'items.*.quantity', 'rule' => 'integer', 'message' => 'Aantal moet een geheel getal zijn.', 'original_message' => 'Quantity must be an integer.', 'pages' => 'checkout'],
            ['field' => 'items.*.quantity', 'rule' => 'min', 'message' => 'Aantal moet minimaal 1 zijn.', 'original_message' => 'Quantity must be at least 1.', 'pages' => 'checkout'],
            ['field' => 'payment_mode', 'rule' => 'in', 'message' => 'Geselecteerde betaalmethode is ongeldig.', 'original_message' => 'Selected payment mode is invalid.', 'pages' => 'checkout'],
            ['field' => 'success_url', 'rule' => 'url', 'message' => 'Success URL moet een geldige URL zijn.', 'original_message' => 'Success URL must be a valid URL.', 'pages' => 'checkout'],
            ['field' => 'cancel_url', 'rule' => 'url', 'message' => 'Cancel URL moet een geldige URL zijn.', 'original_message' => 'Cancel URL must be a valid URL.', 'pages' => 'checkout'],
            ['field' => 'category_id', 'rule' => 'required', 'message' => 'Categorie-id is verplicht.', 'original_message' => 'Category id is required.', 'pages' => 'subcategory'],
            ['field' => 'category_id', 'rule' => 'integer', 'message' => 'Categorie-id moet een geheel getal zijn.', 'original_message' => 'Category id must be an integer.', 'pages' => 'subcategory'],
            ['field' => 'category_id', 'rule' => 'exists', 'message' => 'Geselecteerde categorie is ongeldig.', 'original_message' => 'Selected category is invalid.', 'pages' => 'subcategory'],
            ['field' => 'category_id', 'rule' => 'string', 'message' => 'Categorie-id moet een geldige tekstwaarde zijn.', 'original_message' => 'Category id must be a string.', 'pages' => 'subcategory'],
            ['field' => 'type', 'rule' => 'required', 'message' => 'Type juridische pagina is verplicht.', 'original_message' => 'Legal page type is required.', 'pages' => 'legal-page'],
            ['field' => 'type', 'rule' => 'string', 'message' => 'Type juridische pagina moet een geldige tekstwaarde zijn.', 'original_message' => 'Legal page type must be a valid text value.', 'pages' => 'legal-page'],
            ['field' => 'type', 'rule' => 'in', 'message' => 'Geselecteerd type juridische pagina is ongeldig.', 'original_message' => 'Selected legal page type is invalid.', 'pages' => 'legal-page'],
            ['field' => 'order_number', 'rule' => 'required', 'message' => 'Bestelnummer is verplicht.', 'original_message' => 'Order number is required.', 'pages' => 'payment'],
            ['field' => 'order_number', 'rule' => 'string', 'message' => 'Bestelnummer moet een geldige tekstwaarde zijn.', 'original_message' => 'Order number must be a valid text value.', 'pages' => 'payment'],
            ['field' => 'order_number', 'rule' => 'max', 'message' => 'Bestelnummer mag niet langer zijn dan 255 tekens.', 'original_message' => 'Order number may not be greater than 255 characters.', 'pages' => 'payment'],
            ['field' => 'checkout_session_id', 'rule' => 'required_without', 'message' => 'Checkout session id is verplicht als er geen bestelnummer is opgegeven.', 'original_message' => 'Checkout session id is required when order number is not provided.', 'pages' => 'payment'],
            ['field' => 'checkout_session_id', 'rule' => 'string', 'message' => 'Checkout session id moet een geldige tekstwaarde zijn.', 'original_message' => 'Checkout session id must be a valid text value.', 'pages' => 'payment'],
            ['field' => 'checkout_session_id', 'rule' => 'max', 'message' => 'Checkout session id mag niet langer zijn dan 255 tekens.', 'original_message' => 'Checkout session id may not be greater than 255 characters.', 'pages' => 'payment'],
            ['field' => 'order_number', 'rule' => 'required_without', 'message' => 'Bestelnummer is verplicht als er geen checkout session id is opgegeven.', 'original_message' => 'Order number is required when checkout session id is not provided.', 'pages' => 'payment'],
            ['field' => 'form', 'rule' => 'honeypot', 'message' => 'Spambeveiliging mislukt. Vernieuw de pagina en probeer opnieuw.', 'original_message' => 'Spam protection validation failed. Please reload the page and try again.', 'pages' => 'checkout'],
            ['field' => 'abstract_email', 'rule' => 'disposable', 'message' => 'Tijdelijke of wegwerp-e-mailadressen zijn niet toegestaan.', 'original_message' => 'Temporary or disposable email addresses are not allowed.', 'pages' => 'checkout'],
            ['field' => 'abstract_email', 'rule' => 'invalid_format', 'message' => 'Voer een geldig e-mailadres in.', 'original_message' => 'Please enter a valid email address.', 'pages' => 'checkout'],
            ['field' => 'abstract_email', 'rule' => 'risky', 'message' => 'Voer een geldig niet-risicovol e-mailadres in.', 'original_message' => 'Please enter a valid non-risky email address.', 'pages' => 'checkout'],
            ['field' => 'abstract_email', 'rule' => 'blocked_mail_abuse', 'message' => 'Dit e-mailadres is geblokkeerd wegens herhaald misbruik van ons bestelsysteem. Gebruik een geldig e-mailadres of neem contact op met de winkel.', 'original_message' => 'This email address is blocked due to repeated abuse of our ordering system. Use a valid email address or contact the shop.', 'pages' => 'checkout'],
        ];

        foreach ($messages as $message) {
            $field = trim((string) $message['field']);
            $rule = trim((string) $message['rule']);

            ValidationMessage::query()->updateOrCreate(
                ['field_rule' => $field . '.' . $rule],
                [
                    'field' => $field,
                    'rule' => $rule,
                    'field_rule' => $field . '.' . $rule,
                    'message' => $message['message'],
                    'original_message' => $message['original_message'] ?? $message['message'],
                    'pages' => $message['pages'],
                ]
            );
        }
    }
}
