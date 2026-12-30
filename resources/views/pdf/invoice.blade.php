<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8" />
  <style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1C1D21; margin: 0; padding: 0; }
    .header { background: #1C1D21; color: #E0CEA8; padding: 24px 32px; }
    .header table { width: 100%; border-collapse: collapse; }
    .brand { font-size: 26px; font-weight: bold; letter-spacing: 3px; color: #E0CEA8; }
    .sub { font-size: 10px; color: #CEB88A; margin-top: 4px; }
    .inv-title { font-size: 15px; font-weight: bold; color: #FFFFFF; text-align: right; }
    .inv-meta { font-size: 10px; color: #CEB88A; text-align: right; margin-top: 3px; }
    .body { padding: 24px 32px; }
    .meta-grid { width: 100%; margin-bottom: 20px; }
    .meta-grid td { vertical-align: top; width: 50%; padding: 4px 0; line-height: 1.5; }
    table.items { width: 100%; border-collapse: collapse; margin-top: 10px; }
    table.items th { background: #F7F3EC; text-align: left; padding: 9px 10px; font-size: 10px; border-bottom: 1px solid #C0A97C; }
    table.items td { padding: 11px 10px 12px 10px; border-bottom: 1px solid #EAE2D3; vertical-align: top; line-height: 1.45; }
    .prod-name { display: block; font-weight: bold; margin-bottom: 4px; word-wrap: break-word; }
    .sku { display: block; font-size: 9px; color: #5B5B63; margin-top: 2px; line-height: 1.3; }
    .right { text-align: right; }
    .totals { width: 240px; margin-left: auto; margin-top: 18px; border: 1px solid #C0A97C; background: #FCFAF6; padding: 12px; }
    .totals table { width: 100%; border-collapse: collapse; }
    .totals td { padding: 3px 0; font-size: 10.5px; }
    .grand td { border-top: 1px solid #C0A97C; padding-top: 7px; font-size: 13px; font-weight: bold; color: #7A6136; }
    .footer { position: fixed; bottom: 26px; left: 32px; right: 32px; font-size: 9px; color: #6B6B73; border-top: 1px solid #EAE2D3; padding-top: 8px; }
  </style>
</head>
<body>
@php
  $showGstin = !empty($profile['showGstinOnInvoice']) && !empty($profile['gstin']);
  $showAddr = !empty($profile['showAddressOnInvoice']) && !empty($profile['address']);
  $storeName = $profile['storeName'] ?? 'MIRAKI JEWELS';
@endphp
  <div class="header">
    <table>
      <tr>
        <td>
          <div class="brand">{{ $storeName }}</div>
          <div class="sub">
            @if(!empty($profile['legalName'])) {{ $profile['legalName'] }} @else Online Jewellery Store @endif
            @if($showGstin) | GSTIN: {{ $profile['gstin'] }} @endif
          </div>
        </td>
        <td class="right">
          <div class="inv-title">{{ $showGstin ? 'TAX INVOICE' : 'INVOICE' }}</div>
          <div class="inv-meta">Invoice: {{ $order->invoice_number }}</div>
          <div class="inv-meta">Date: {{ $order->created_at->format('d/m/Y') }}</div>
        </td>
      </tr>
    </table>
  </div>

  <div class="body">
    <table class="meta-grid">
      <tr>
        <td>
          <strong>Sold By:</strong><br/>
          {{ $storeName }}<br/>
          @if($showAddr) {{ $profile['address'] }}<br/> @endif
          @if(!empty($profile['phone'])) Phone: {{ $profile['phone'] }}<br/> @endif
          @if(!empty($profile['email'])) Email: {{ $profile['email'] }} @endif
        </td>
        <td>
          <strong>Billed To:</strong><br/>
          {{ $order->customer_name }}<br/>
          Phone: {{ $order->customer_phone }}<br/>
          @if($order->customer_email) Email: {{ $order->customer_email }}<br/> @endif
          @if($order->shipping_address)
            {{ $order->shipping_address['line1'] ?? '' }}, {{ $order->shipping_address['city'] ?? '' }},
            {{ $order->shipping_address['state'] ?? '' }} - {{ $order->shipping_address['pincode'] ?? '' }}
          @endif
        </td>
      </tr>
    </table>

    <table class="items">
      <thead>
        <tr>
          <th style="width: 50%">Item / SKU</th>
          <th class="right" style="width: 10%">Qty</th>
          <th class="right" style="width: 14%">Taxable</th>
          <th class="right" style="width: 12%">GST</th>
          <th class="right" style="width: 14%">Total</th>
        </tr>
      </thead>
      <tbody>
        @foreach($order->items as $item)
          <tr>
            <td>
              <span class="prod-name">{{ $item->product_name }}</span>
              @if($item->sku) <span class="sku">SKU: {{ $item->sku }}</span> @endif
            </td>
            <td class="right">{{ $item->quantity }}</td>
            <td class="right">Rs. {{ number_format($item->taxable_value, 2) }}</td>
            <td class="right">Rs. {{ number_format($item->cgst_amount + $item->sgst_amount + $item->igst_amount, 2) }}</td>
            <td class="right"><strong>Rs. {{ number_format($item->line_total, 2) }}</strong></td>
          </tr>
        @endforeach
      </tbody>
    </table>

    <div class="totals">
      <table>
        <tr><td>Taxable Subtotal</td><td class="right">Rs. {{ number_format($order->taxable_amount, 2) }}</td></tr>
        @if($order->discount_amount > 0)
          <tr><td>Discount</td><td class="right">-Rs. {{ number_format($order->discount_amount, 2) }}</td></tr>
        @endif
        @if($order->igst_amount > 0)
          <tr><td>IGST (3%)</td><td class="right">Rs. {{ number_format($order->igst_amount, 2) }}</td></tr>
        @else
          <tr><td>CGST (1.5%)</td><td class="right">Rs. {{ number_format($order->cgst_amount, 2) }}</td></tr>
          <tr><td>SGST (1.5%)</td><td class="right">Rs. {{ number_format($order->sgst_amount, 2) }}</td></tr>
        @endif
        <tr class="grand"><td>Grand Total</td><td class="right">Rs. {{ number_format($order->grand_total, 0) }}</td></tr>
      </table>
    </div>
    <p style="margin-top: 12px; font-size: 10px;">
      <strong>Payment:</strong> {{ $order->payment_method }} ({{ $order->payment_status }}) &nbsp;|&nbsp;
      <strong>Order #:</strong> {{ $order->order_number }}
    </p>
  </div>

  <div class="footer">
    <table style="width:100%;">
      <tr>
        <td>Thank you for shopping with {{ $storeName }}. This is a computer-generated invoice.</td>
        <td class="right"><strong>For {{ $storeName }}</strong> — Authorized Signatory</td>
      </tr>
    </table>
  </div>
</body>
</html>
