<?php

namespace App\Http\Resources\Setting;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SystemSettingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // ── Vacation-mode logic ──────────────────────────────────────────────
        $vacationDatesRaw = $this->value['vacationDates'] ?? '';
        $vacationDatesArr = array_values(array_filter(
            array_map('trim', explode(',', $vacationDatesRaw))
        ));
        $today            = now()->toDateString();   // Y-m-d
        $vacationModeOn   = (bool)($this->value['vacationMode'] ?? false);
        $isTodayHoliday   = $vacationModeOn && in_array($today, $vacationDatesArr, true);
        // ────────────────────────────────────────────────────────────────────

        return [
            'variable' => $this->variable,
            'value' => [
                'appName'                             => $this->value['appName'] ?? '',
                'sellerSupportNumber'                 => $this->value['sellerSupportNumber'] ?? '',
                'sellerSupportEmail'                  => $this->value['sellerSupportEmail'] ?? '',
                'systemTimezone'                      => $this->value['systemTimezone'] ?? '',
                'copyrightDetails'                    => $this->value['copyrightDetails'] ?? '',
                'logo'                                => $this->value['logo'] ? url('storage/' . $this->value['logo']) : '',
                'favicon'                             => $this->value['favicon'] ? url('storage/' . $this->value['favicon']) : '',
                'companyAddress'                      => $this->value['companyAddress'] ?? '',
                'adminSignature'                      => !empty($this->value['adminSignature']) ? url('storage/' . $this->value['adminSignature']) : '',
                'enableThirdPartyStoreSync'           => $this->value['enableThirdPartyStoreSync'] ?? false,
                'Shopify'                             => $this->value['Shopify'] ?? false,
                'Woocommerce'                         => $this->value['Woocommerce'] ?? false,
                'etsy'                                => $this->value['etsy'] ?? false,
                'checkoutType'                        => $this->value['checkoutType'] ?? 'multi_store',
                'minimumCartAmount'                   => $this->value['minimumCartAmount'] ?? 0.0,
                'maximumItemsAllowedInCart'            => $this->value['maximumItemsAllowedInCart'] ?? 0.0,
                'lowStockLimit'                       => $this->value['lowStockLimit'] ?? '',
                'maximumDistanceToNearestStore'       => $this->value['maximumDistanceToNearestStore'] ?? '',
                'enableWallet'                        => $this->value['enableWallet'] ?? false,
                'welcomeWalletBalanceAmount'          => $this->value['welcomeWalletBalanceAmount'] ?? 0.0,
                'sellerAppMaintenanceMode'            => $this->value['sellerAppMaintenanceMode'] ?? false,
                'sellerAppMaintenanceMessage'         => $this->value['sellerAppMaintenanceMessage'] ?? '',
                'webMaintenanceMode'                  => $this->value['webMaintenanceMode'] ?? false,
                'webMaintenanceMessage'               => $this->value['webMaintenanceMessage'] ?? '',
                'demoMode'                            => $this->value['demoMode'] ?? false,
                'adminDemoModeMessage'                => $this->value['adminDemoModeMessage'] ?? '',
                'sellerDemoModeMessage'               => $this->value['sellerDemoModeMessage'] ?? '',
                'customerDemoModeMessage'             => $this->value['customerDemoModeMessage'] ?? '',
                'customerLocationDemoModeMessage'     => $this->value['customerLocationDemoModeMessage'] ?? '',
                'deliveryBoyDemoModeMessage'          => $this->value['deliveryBoyDemoModeMessage'] ?? '',
                'referEarnStatus'                     => $this->value['referEarnStatus'] ?? false,
                'referEarnMethodUser'                 => $this->value['referEarnMethodUser'] ?? '',
                'referEarnBonusUser'                  => $this->value['referEarnBonusUser'] ?? '',
                'referEarnMaximumBonusAmountUser'     => $this->value['referEarnMaximumBonusAmountUser'] ?? '',
                'referEarnMethodReferral'             => $this->value['referEarnMethodReferral'] ?? '',
                'referEarnBonusReferral'              => $this->value['referEarnBonusReferral'] ?? '',
                'referEarnMaximumBonusAmountReferral' => $this->value['referEarnMaximumBonusAmountReferral'] ?? '',
                'referEarnMinimumOrderAmount'         => $this->value['referEarnMinimumOrderAmount'] ?? '',
                'referEarnNumberOfTimesBonus'         => $this->value['referEarnNumberOfTimesBonus'] ?? '',
                'currency'                            => $this->value['currency'] ?? 'USD',
                'currencySymbol'                      => $this->value['currencySymbol'] ?? '$',

                // ── Feature 1: Vacation Mode ─────────────────────────────────
                // vacationMode      → true/false (admin toggled it on)
                // vacationDates     → array of "YYYY-MM-DD" strings
                // vacationMessage   → string shown in popup
                // isTodayHoliday    → TRUE only when mode is ON + today is in the dates list
                //                     The app reads ONLY this field to decide whether to show the popup.
                'vacationMode'    => $vacationModeOn,
                'vacationDates'   => $vacationDatesArr,
                'vacationMessage' => $this->value['vacationMessage'] ?? 'Today is a Holiday. Ordering is not available.',
                'isTodayHoliday'  => $isTodayHoliday,
                // ────────────────────────────────────────────────────────────
            ],
        ];
    }
}