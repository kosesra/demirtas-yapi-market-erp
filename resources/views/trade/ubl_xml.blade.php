{!! '<' . '?xml version="1.0" encoding="UTF-8"?' . '>' !!}
<Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2"
         xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2"
         xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2">
    <cbc:UBLVersionID>2.1</cbc:UBLVersionID>
    <cbc:CustomizationID>TR1.2</cbc:CustomizationID>
    <cbc:ProfileID>TICARIFATURA</cbc:ProfileID>
    <cbc:ID>{{ $invoice->invoice_no }}</cbc:ID>
    <cbc:CopyIndicator>false</cbc:CopyIndicator>
    <cbc:UUID>{{ \Illuminate\Support\Str::uuid() }}</cbc:UUID>
    <cbc:IssueDate>{{ $invoice->invoice_date }}</cbc:IssueDate>
    <cbc:InvoiceTypeCode>SATIS</cbc:InvoiceTypeCode>
    <cbc:DocumentCurrencyCode>TRY</cbc:DocumentCurrencyCode>
    <cbc:LineCountNumeric>{{ $items->count() }}</cbc:LineCountNumeric>

    <cac:AccountingSupplierParty>
        <cac:Party>
            <cac:PartyIdentification><cbc:ID schemeID="VKN">1234567890</cbc:ID></cac:PartyIdentification>
            <cac:PartyName><cbc:Name>DEMİRTAŞ YAPI MARKET İNŞAAT MALZEMELERİ TOPTAN TİC. LTD. ŞTİ.</cbc:Name></cac:PartyName>
            <cac:PostalAddress><cbc:CityName>Sivas</cbc:CityName><cac:Country><cbc:Name>Türkiye</cbc:Name></cac:Country></cac:PostalAddress>
        </cac:Party>
    </cac:AccountingSupplierParty>

    <cac:AccountingCustomerParty>
        <cac:Party>
            <cac:PartyIdentification><cbc:ID schemeID="{{ strlen((string)$account->tax_number) === 11 ? 'TCKN' : 'VKN' }}">{{ $account->tax_number ?? '11111111111' }}</cbc:ID></cac:PartyIdentification>
            <cac:PartyName><cbc:Name>{{ $account->name }}</cbc:Name></cac:PartyName>
            <cac:PostalAddress><cbc:CityName>{{ $account->city ?? 'Sivas' }}</cbc:CityName><cac:Country><cbc:Name>Türkiye</cbc:Name></cac:Country></cac:PostalAddress>
        </cac:Party>
    </cac:AccountingCustomerParty>

    <cac:TaxTotal>
        <cbc:TaxAmount currencyID="TRY">{{ number_format($invoice->vat_total, 2, '.', '') }}</cbc:TaxAmount>
    </cac:TaxTotal>

    <cac:LegalMonetaryTotal>
        <cbc:LineExtensionAmount currencyID="TRY">{{ number_format($invoice->subtotal, 2, '.', '') }}</cbc:LineExtensionAmount>
        <cbc:TaxExclusiveAmount currencyID="TRY">{{ number_format($invoice->subtotal - $invoice->discount_total, 2, '.', '') }}</cbc:TaxExclusiveAmount>
        <cbc:TaxInclusiveAmount currencyID="TRY">{{ number_format($invoice->grand_total, 2, '.', '') }}</cbc:TaxInclusiveAmount>
        <cbc:AllowanceTotalAmount currencyID="TRY">{{ number_format($invoice->discount_total, 2, '.', '') }}</cbc:AllowanceTotalAmount>
        <cbc:PayableAmount currencyID="TRY">{{ number_format($invoice->grand_total, 2, '.', '') }}</cbc:PayableAmount>
    </cac:LegalMonetaryTotal>

    @foreach($items as $idx => $item)
    <cac:InvoiceLine>
        <cbc:ID>{{ $idx + 1 }}</cbc:ID>
        <cbc:InvoicedQuantity unitCode="C62">{{ $item->quantity }}</cbc:InvoicedQuantity>
        <cbc:LineExtensionAmount currencyID="TRY">{{ number_format($item->quantity * $item->unit_price, 2, '.', '') }}</cbc:LineExtensionAmount>
        <cac:Item><cbc:Name>{{ $item->name }}</cbc:Name></cac:Item>
        <cac:Price><cbc:PriceAmount currencyID="TRY">{{ number_format($item->unit_price, 2, '.', '') }}</cbc:PriceAmount></cac:Price>
    </cac:InvoiceLine>
    @endforeach
</Invoice>