<?php
namespace Tests\Unit;

use App\Support\ScheduleDFields;
use PHPUnit\Framework\TestCase;

class ScheduleDFieldsTest extends TestCase
{
    public function test_minor_units_are_exact(): void
    {
        $this->assertSame(1, ScheduleDFields::minor('0.01'));
        $this->assertSame(110, ScheduleDFields::minor('1.1'));
        $this->assertSame(999999999999, ScheduleDFields::minor('9999999999.99'));
        $this->assertSame('900.00', ScheduleDFields::formatMinor(90000));
        $this->assertSame('0.05', ScheduleDFields::formatMinor(5));
    }

    public function test_normalization_preserves_leading_zeros_and_normalizes_reference_and_currency(): void
    {
        $data = ScheduleDFields::normalize(['reference' => ' abc-1 ', 'currency' => ' etb ', 'recipient_tin' => '0012345678']);
        $this->assertSame('ABC-1', $data['reference']);
        $this->assertSame('ETB', $data['currency']);
        $this->assertSame('0012345678', $data['recipient_tin']);
    }
}
