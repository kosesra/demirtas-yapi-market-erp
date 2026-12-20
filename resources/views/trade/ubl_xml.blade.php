{!! '<' . '?xml version="1.0" encoding="UTF-8"?' . '>' !!}
<Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2"
         xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2"
         xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2"
         xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">
    <cbc:UBLVersionID>2.1</cbc:UBLVersionID>
    <cbc:CustomizationID>TR1.2</cbc:CustomizationID>
    <cbc:ProfileID>TICARIFATURA</cbc:ProfileID>
    <cbc:ID>{{ $invoice->invoice_no }}</cbc:ID>
    <cbc:CopyIndicator>false</cbc:CopyIndicator>
    <cbc:UUID>{{ $ettnUuid }}</cbc:UUID>
    <cbc:IssueDate>{{ $invoice->invoice_date }}</cbc:IssueDate>
    <cbc:IssueTime>{{ \Carbon\Carbon::parse($invoice->created_at ?? now())->format('H:i:s') }}</cbc:IssueTime>
    <cbc:InvoiceTypeCode>SATIS</cbc:InvoiceTypeCode>
    <cbc:Note>Demirtaş Yapı Market - Vetra ERP ile üretilen GİB UBL-TR 1.2 e-Fatura çıktısıdır.</cbc:Note>
    <cbc:DocumentCurrencyCode>{{ $invoice->currency ?? 'TRY' }}</cbc:DocumentCurrencyCode>
    <cbc:LineCountNumeric>{{ count($calc['lines']) }}</cbc:LineCountNumeric>

    <cac:AccountingSupplierParty>
        <cac:Party>
            <cac:PartyIdentification>
                <cbc:ID schemeID="VKN">1234567890</cbc:ID>
            </cac:PartyIdentification>
            <cac:PartyName>
                <cbc:Name>DEMİRTAŞ YAPI MARKET İNŞAAT MALZEMELERİ TOPTAN TİC. LTD. ŞTİ.</cbc:Name>
            </cac:PartyName>
            <cac:PostalAddress>
                <cbc:CitySubdivisionName>Merkez</cbc:CitySubdivisionName>
                <cbc:CityName>Sivas</cbc:CityName>
                <cac:Country>
                    <cbc:Name>Türkiye</cbc:Name>
                </cac:Country>
            </cac:PostalAddress>
            <cac:PartyTaxScheme>
                <cac:TaxScheme>
                    <cbc:Name>Kale Vergi Dairesi</cbc:Name>
                </cac:TaxScheme>
            </cac:PartyTaxScheme>
        </cac:Party>
    </cac:AccountingSupplierParty>

    <cac:AccountingCustomerParty>
        <cac:Party>
            @php
                $taxNo = preg_replace('/\D/', '', (string) ($account->tax_number ?? ''));
                $scheme = strlen($taxNo) === 11 ? 'TCKN' : 'VKN';
                $taxNo = $taxNo !== '' ? $taxNo : '1111111111';
            @endphp
            <cac:PartyIdentification>
                <cbc:ID schemeID="{{ $scheme }}">{{ $taxNo }}</cbc:ID>
            </cac:PartyIdentification>
            <cac:PartyName>
                <cbc:Name>{{ $account->name }}</cbc:Name>
            </cac:PartyName>
            <cac:PostalAddress>
                <cbc:CitySubdivisionName>{{ $account->district ?? 'Merkez' }}</cbc:CitySubdivisionName>
                <cbc:CityName>{{ $account->city ?? 'Sivas' }}</cbc:CityName>
                <cac:Country>
                    <cbc:Name>Türkiye</cbc:Name>
                </cac:Country>
            </cac:PostalAddress>
            <cac:PartyTaxScheme>
                <cac:TaxScheme>
                    <cbc:Name>{{ $account->tax_office ?? 'Sivas' }}</cbc:Name>
                </cac:TaxScheme>
            </cac:PartyTaxScheme>
        </cac:Party>
    </cac:AccountingCustomerParty>

    <cac:TaxTotal>
        <cbc:TaxAmount currencyID="{{ $invoice->currency ?? 'TRY' }}">{{ number_format($calc['vat_total'], 2, '.', '') }}</cbc:TaxAmount>
        @foreach($calc['vat_breakdown'] as $vb)
        <cac:TaxSubtotal>
            <cbc:TaxableAmount currencyID="{{ $invoice->currency ?? 'TRY' }}">{{ number_format($vb['taxable_amount'], 2, '.', '') }}</cbc:TaxableAmount>
            <cbc:TaxAmount currencyID="{{ $invoice->currency ?? 'TRY' }}">{{ number_format($vb['vat_amount'], 2, '.', '') }}</cbc:TaxAmount>
            <cbc:Percent>{{ $vb['vat_rate'] }}</cbc:Percent>
            <cac:TaxCategory>
                <cac:TaxScheme>
                    <cbc:Name>KDV</cbc:Name>
                    <cbc:TaxTypeCode>0015</cbc:TaxTypeCode>
                </cac:TaxScheme>
            </cac:TaxCategory>
        </cac:TaxSubtotal>
        @endforeach
    </cac:TaxTotal>

    <cac:LegalMonetaryTotal>
        <cbc:LineExtensionAmount currencyID="{{ $invoice->currency ?? 'TRY' }}">{{ number_format($calc['subtotal'], 2, '.', '') }}</cbc:LineExtensionAmount>
        <cbc:TaxExclusiveAmount currencyID="{{ $invoice->currency ?? 'TRY' }}">{{ number_format($calc['taxable_total'], 2, '.', '') }}</cbc:TaxExclusiveAmount>
        <cbc:TaxInclusiveAmount currencyID="{{ $invoice->currency ?? 'TRY' }}">{{ number_format($calc['grand_total'], 2, '.', '') }}</cbc:TaxInclusiveAmount>
        <cbc:AllowanceTotalAmount currencyID="{{ $invoice->currency ?? 'TRY' }}">{{ number_format($calc['discount_total'], 2, '.', '') }}</cbc:AllowanceTotalAmount>
        <cbc:PayableAmount currencyID="{{ $invoice->currency ?? 'TRY' }}">{{ number_format($calc['grand_total'], 2, '.', '') }}</cbc:PayableAmount>
    </cac:LegalMonetaryTotal>

    @foreach($calc['lines'] as $idx => $line)
    <cac:InvoiceLine>
        <cbc:ID>{{ $idx + 1 }}</cbc:ID>
        <cbc:InvoicedQuantity unitCode="{{ $unitService->ublUnitCode($line['unit']) }}">{{ number_format($line['quantity'], 3, '.', '') }}</cbc:InvoicedQuantity>
        <cbc:LineExtensionAmount currencyID="{{ $invoice->currency ?? 'TRY' }}">{{ number_format($line['taxable_base'], 2, '.', '') }}</cbc:LineExtensionAmount>
        @if($line['total_discount_amount'] > 0)
        <cac:AllowanceCharge>
            <cbc:ChargeIndicator>false</cbc:ChargeIndicator>
            <cbc:AllowanceChargeReason>Satır ve Genel İskonto</cbc:AllowanceChargeReason>
            <cbc:MultiplierFactorNumeric>{{ $line['line_gross'] > 0 ? number_format($line['total_discount_amount'] / $line['line_gross'], 4, '.', '') : '0.0000' }}</cbc:MultiplierFactorNumeric>
            <cbc:Amount currencyID="{{ $invoice->currency ?? 'TRY' }}">{{ number_format($line['total_discount_amount'], 2, '.', '') }}</cbc:Amount>
            <cbc:BaseAmount currencyID="{{ $invoice->currency ?? 'TRY' }}">{{ number_format($line['line_gross'], 2, '.', '') }}</cbc:BaseAmount>
        </cac:AllowanceCharge>
        @endif
        <cac:TaxTotal>
            <cbc:TaxAmount currencyID="{{ $invoice->currency ?? 'TRY' }}">{{ number_format($line['vat_amount'], 2, '.', '') }}</cbc:TaxAmount>
            <cac:TaxSubtotal>
                <cbc:TaxableAmount currencyID="{{ $invoice->currency ?? 'TRY' }}">{{ number_format($line['taxable_base'], 2, '.', '') }}</cbc:TaxableAmount>
                <cbc:TaxAmount currencyID="{{ $invoice->currency ?? 'TRY' }}">{{ number_format($line['vat_amount'], 2, '.', '') }}</cbc:TaxAmount>
                <cbc:Percent>{{ $line['vat_rate'] }}</cbc:Percent>
                <cac:TaxCategory>
                    <cac:TaxScheme>
                        <cbc:Name>KDV</cbc:Name>
                        <cbc:TaxTypeCode>0015</cbc:TaxTypeCode>
                    </cac:TaxScheme>
                </cac:TaxCategory>
            </cac:TaxSubtotal>
        </cac:TaxTotal>
        <cac:Item>
            <cbc:Name>{{ $line['name'] }}</cbc:Name>
            <cac:SellersItemIdentification>
                <cbc:ID>{{ $line['code'] }}</cbc:ID>
            </cac:SellersItemIdentification>
        </cac:Item>
        <cac:Price>
            <cbc:PriceAmount currencyID="{{ $invoice->currency ?? 'TRY' }}">{{ number_format($line['unit_price'], 2, '.', '') }}</cbc:PriceAmount>
        </cac:Price>
    </cac:InvoiceLine>
    @endforeach
</Invoice>
