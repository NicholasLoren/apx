<?php

namespace App\Support\Strings;

use Attribute;

/**
 * Marks a class constant that holds interface labels (NFR-09), such as
 * ['issued' => 'Waiting for payment', …]. PHP does not allow __() in a constant,
 * so the labels are written in English and translated where they are shown
 * (`__(Invoice::STATUSES[$status])`, or `x-ui.select`, which translates its
 * options). `apx:strings` reads marked constants so their labels are listed.
 */
#[Attribute(Attribute::TARGET_CLASS_CONSTANT)]
final class Translatable {}
