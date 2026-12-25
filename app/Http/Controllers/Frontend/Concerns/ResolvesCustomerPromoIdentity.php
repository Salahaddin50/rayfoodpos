<?php

namespace App\Http\Controllers\Frontend\Concerns;

use App\Services\CustomerSessionService;
use App\Support\WhatsAppNormalizer;
use Illuminate\Http\Request;

trait ResolvesCustomerPromoIdentity
{
    /**
     * Signed-in customers are identified by their session.
     * Guests still send the WhatsApp number themselves.
     *
     * @return array{whatsapp: string, signed_in: bool}|null
     */
    protected function promoIdentity(Request $request, bool $phoneRequired = true): ?array
    {
        $session = app(CustomerSessionService::class)->fromRequest($request);
        if ($session) {
            $request->merge(['phone' => $session['whatsapp']]);

            return [
                'whatsapp'  => $session['whatsapp'],
                'signed_in' => true,
            ];
        }

        $whatsapp = WhatsAppNormalizer::normalize($request->input('phone'));
        if ($whatsapp === '') {
            return $phoneRequired ? null : ['whatsapp' => '', 'signed_in' => false];
        }

        return [
            'whatsapp'  => $whatsapp,
            'signed_in' => false,
        ];
    }
}
