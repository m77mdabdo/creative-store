<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\Shipping\ShipmentCarrierService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShipmentCarrierController extends Controller
{
    public function __construct(private readonly ShipmentCarrierService $carriers)
    {
    }

    public function book(Shipment $shipment): RedirectResponse
    {
        try {
            $shipment = $this->carriers->book($shipment);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Waybill :number created.', ['number' => $shipment->tracking_number]));
    }

    public function sync(Shipment $shipment): RedirectResponse
    {
        $new = $this->carriers->sync($shipment);

        return back()->with('success', trans_choice('{0} Tracking is up to date.|{1} 1 new tracking update.|[2,*] :count new tracking updates.', $new, ['count' => $new]));
    }

    public function label(Shipment $shipment): StreamedResponse|RedirectResponse
    {
        // A tracking number typed in by hand has no carrier label behind it.
        if (! $this->carriers->hasLabel($shipment)) {
            return back()->with('error', __('No shipping label was saved for this shipment. Create the waybill with the carrier to get one.'));
        }

        return Storage::disk('local')->download(
            $this->carriers->labelPath($shipment->tracking_number),
            'label-' . $shipment->tracking_number . '.pdf',
        );
    }
}
