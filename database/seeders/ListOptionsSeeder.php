<?php

namespace Database\Seeders;

use App\Models\ListOption;
use Illuminate\Database\Seeder;

/**
 * Starting values for the dropdown lists kept in `list_options` (Settings →
 * Dropdown lists). Idempotent: a value an admin renamed, hid or reordered
 * keeps its changes; one they removed comes back only if it was never there.
 */
class ListOptionsSeeder extends Seeder
{
    public const DEFAULTS = [
        // Short form => label. The short form shows after a price: $9,813 /t.
        'units' => [
            't' => 'per tonne', 'kg' => 'per kg', 'mtu' => 'per mtu', 'oz' => 'per troy ounce', 't LCE' => 'per tonne LCE',
            'ha' => 'per hectare', 'lot' => 'for the lot', 'month' => 'per month',
        ],
        // FR-48: how a buyer may pay a seller. Banks and cards only (D-31): no cash (anti-money-laundering), no mobile money.
        // FR-49: what a listing document is.
        'document-kinds' => [
            'assay-certificate' => 'Assay certificate', 'licence' => 'Mineral licence or permit', 'proof-of-ownership' => 'Proof of ownership',
            'export-permit' => 'Export permit', 'test-work' => 'Test-work or metallurgical report', 'survey-report' => 'Survey or geological report',
            'purchase-invoice' => 'Purchase invoice', 'other' => 'Other document',
        ],
        // FR-120: tags for the services catalogue.
        'standards' => [
            'jorc-2012' => 'JORC Code (2012)', 'ni-43-101' => 'NI 43-101', 'samrec' => 'SAMREC Code', 'perc' => 'PERC Reporting Standard',
            'crirsco' => 'CRIRSCO Template', 'ifc-ps' => 'IFC Performance Standards', 'iso-14001' => 'ISO 14001', 'iso-45001' => 'ISO 45001',
            'oecd-ddg' => 'OECD Due Diligence Guidance', 'icglr-rcm' => 'ICGLR Regional Certification Mechanism',
        ],
        'payment-methods' => [
            'bank-transfer' => 'Bank transfer',
            'card' => 'Card',
            'letter-of-credit' => 'Letter of credit',
        ],
        // FR-49: kinds of equipment, from the P2P exchange brief (09-p2p-exchange.md).
        'equipment-categories' => [
            'processing-plant' => 'Mineral processing plant',
            'crushers-and-mills' => 'Ball mill, jaw crusher or hammer mill',
            'gravity-concentrators' => 'Shaking table or centrifugal concentrator',
            'flotation' => 'Flotation equipment',
            'cip-cil' => 'CIP / CIL equipment',
            'pumps-and-generators' => 'Pump or generator',
            'earthmoving' => 'Excavator or earthmoving equipment',
            'drilling' => 'Drilling equipment',
            'laboratory' => 'Laboratory equipment',
            'geophysical' => 'Geophysical equipment',
            'other' => 'Other mining machinery',
        ],
        // FR-10 service families.
        'services' => [
            'geology' => 'Exploration and geology',
            'compliance' => 'Licensing and compliance',
            'project-management' => 'Project management',
            'expert-sourcing' => 'Find an expert',
        ],
        // FR-14: the owner's 16 service categories, grouping the catalogue on /services.
        'service-categories' => [
            'geological-services' => 'Geological services',
            'mineral-exploration' => 'Mineral exploration',
            'geophysics' => 'Geophysics',
            'resource-evaluation' => 'Resource evaluation',
            'mining-engineering' => 'Mining engineering',
            'mineral-processing' => 'Mineral processing',
            'extractive-metallurgy' => 'Extractive metallurgy',
            'laboratory-services' => 'Laboratory services',
            'drilling-services' => 'Drilling services',
            'mine-infrastructure' => 'Mine infrastructure',
            'environmental-services' => 'Environmental services',
            'esg-and-community' => 'ESG and community services',
            'regulatory-and-legal' => 'Regulatory and legal services',
            'project-development' => 'Project development',
            'procurement-and-technical-support' => 'Procurement and technical support',
            'asm-technical-support' => 'ASM technical support',
        ],
        // FR-54: the owner's expert categories, asked for on the consultation form (FR-63).
        'experts' => [
            'geologist' => 'Geologist',
            'metallurgical-engineer' => 'Metallurgical engineer',
            'mining-engineer' => 'Mining engineer',
            'mineral-processing-engineer' => 'Mineral processing engineer',
            'exploration-geophysicist' => 'Exploration geophysicist',
            'geotechnical-engineer' => 'Geotechnical engineer or specialist',
            'chemist' => 'Chemist',
            'drilling-and-blasting' => 'Drilling and blasting specialist',
            'technical-operator' => 'Technical operator',
            'mine-surveyor' => 'Mine surveyor',
            'laboratory-technician' => 'Laboratory technician',
            'mining-lawyer' => 'Mining lawyer',
            'esg' => 'Environmental, social and governance (ESG) specialist',
            'mine-support-and-tunnelling' => 'Mine support and tunnelling expert',
            'mine-drainage' => 'Mine drainage expert',
            'mine-ventilation' => 'Mine ventilation expert',
            'resource-estimation' => 'Mineral resource estimation specialist',
            'exploration-drilling' => 'Exploration drilling specialist',
            'health-and-safety' => 'Health and safety professional',
            'economics-and-finance' => 'Mineral economist or project finance specialist',
            'rehabilitation-and-environment' => 'Mine rehabilitation and environmental specialist',
            'other' => 'Other mining professional',
        ],
        'reasons' => [
            'photos' => 'Photos don’t show the material for sale.',
            'assay' => 'Add an assay report or certificate.',
            'price' => 'The price or quantity looks wrong.',
            'licence' => 'The licence number isn’t on the register.',
            'contacts' => 'Remove phone numbers, emails and links from the text.',
            'duplicate' => 'This repeats another of your listings.',
        ],
    ];

    public function run(): void
    {
        foreach (self::DEFAULTS as $list => $options) {
            if (ListOption::where('list', $list)->exists()) {
                continue; // the list has been set up; edits stand
            }
            $sort = 0;
            foreach ($options as $slug => $name) {
                ListOption::create(['list' => $list, 'slug' => $slug, 'name' => $name, 'sort' => $sort++]);
            }
        }
    }
}
