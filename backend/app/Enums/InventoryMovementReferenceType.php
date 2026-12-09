<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

enum InventoryMovementReferenceType: string
{
    use EnumHelpers;

    case Order = 'order';
    case InboundShipment = 'inbound_shipment';
    case Transfer = 'transfer';
    case Adjustment = 'adjustment';
    case ReturnRequest = 'return';
    case SubOrder = 'sub_order';
    case CampaignSample = 'campaign_sample';
    case WarrantyReplacement = 'warranty_replacement';
    case Rto = 'rto';
    case FbnInboundRequest = 'fbn_inbound_request';
    case FbnRemovalRequest = 'fbn_removal_request';
    case StoreSale = 'store_sale';      // M1-02 in-store sale / void
    case StoreRefund = 'store_refund';  // M1-02 in-store refund
}
