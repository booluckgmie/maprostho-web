<?php

namespace App\Services\Billplz;

use Illuminate\Support\Facades\Http;

/**
 * Minimal Billplz v3 client: create a bill and return its id and hosted payment URL.
 * Keys come from config/services.php (.env), never from code. Sandbox vs live is the base URL.
 */
class BillplzClient
{
    /** @return array{id: string, url: string} */
    public function createBill(string $name, string $email, int $amountCents, string $description, string $reference, string $callbackUrl, string $redirectUrl): array
    {
        $response = Http::withBasicAuth((string) config('services.billplz.api_key'), '')
            ->asForm()
            ->timeout(15)
            ->post(rtrim((string) config('services.billplz.base_url'), '/').'/v3/bills', [
                'collection_id' => config('services.billplz.collection_id'),
                'email' => $email,
                'name' => $name,
                'amount' => $amountCents, // Billplz amounts are in sen
                'callback_url' => $callbackUrl,
                'redirect_url' => $redirectUrl,
                'description' => mb_substr($description, 0, 200),
                'reference_1_label' => 'Ref',
                'reference_1' => $reference,
            ]);

        // Throws RequestException on 4xx/5xx; the caller treats any failure as "payment could not be started".
        $response->throw();

        $id = $response->json('id');
        $url = $response->json('url');
        if (! is_string($id) || ! is_string($url) || $id === '' || $url === '') {
            throw new \RuntimeException('Billplz returned an unexpected response.');
        }

        return ['id' => $id, 'url' => $url];
    }
}
