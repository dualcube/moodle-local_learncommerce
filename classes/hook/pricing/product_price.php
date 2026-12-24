<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Hook: the price of a product for a buyer, in a currency.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\hook\pricing;

/**
 * Hook: the price of a product for a buyer, in a currency.
 *
 * Dispatched every time the store works out what a course costs, so a listener's price
 * shows on the shop, the product page and in the cart alike. Without listeners the
 * price is the product's sale or regular price, and is only asked for in the store currency.
 */
#[\core\attribute\label('Lets plugins change what a course costs, for a buyer and currency.')]
#[\core\attribute\tags('learncommerce')]
final class product_price {
    /**
     * Constructor.
     *
     * @param \stdClass $product Product record.
     * @param string $currency Currency the price is wanted in.
     * @param int $userid Buyer, 0 for a visitor.
     * @param int $now Time the price applies at.
     * @param float|null $price Price to pay; null while no-one could price this currency.
     * @param float|null $regularprice Price before any sale, shown struck through when higher.
     * @param string $note Short note shown next to the price, e.g. "/month" or "+ $5 signup fee".
     * @param string|null $access Replaces the "Lifetime access"/"N days access" line; null keeps it.
     */
    public function __construct(
        /** @var \stdClass Product record. */
        public readonly \stdClass $product,
        /** @var string Currency the price is wanted in. */
        public readonly string $currency,
        /** @var int Buyer, 0 for a visitor. */
        public readonly int $userid,
        /** @var int Time the price applies at. */
        public readonly int $now,
        /** @var float|null Price to pay. */
        private ?float $price,
        /** @var float|null Regular price. */
        private ?float $regularprice,
        /** @var string Short note shown next to the price, e.g. "/month" or "+ $5 signup fee". */
        private string $note = '',
        /** @var string|null Replaces the "Lifetime access"/"N days access" line; null keeps it. */
        private ?string $access = null,
    ) {
    }

    /**
     * Price to pay, or null when it isn't known in this currency yet.
     *
     * @return float|null
     */
    public function get_price(): ?float {
        return $this->price;
    }

    /**
     * Price before any sale.
     *
     * @return float|null
     */
    public function get_regular_price(): ?float {
        return $this->regularprice;
    }

    /**
     * Set the price to pay and, optionally, the regular price it is compared with.
     *
     * @param float $price
     * @param float|null $regularprice Left as it is when null.
     */
    public function set_price(float $price, ?float $regularprice = null): void {
        $this->price = max(0.0, $price);

        if ($regularprice !== null) {
            $this->regularprice = max(0.0, $regularprice);
        }
    }

    /**
     * A short note shown next to the price, e.g. "/month" or "+ $5 signup fee".
     *
     * @return string
     */
    public function get_note(): string {
        return $this->note;
    }

    /**
     * Set the note shown next to the price.
     *
     * @param string $note
     */
    public function set_note(string $note): void {
        $this->note = $note;
    }

    /**
     * Replacement for the "Lifetime access"/"N days access" line, or null to keep it.
     *
     * @return string|null
     */
    public function get_access(): ?string {
        return $this->access;
    }

    /**
     * Replace the "Lifetime access"/"N days access" line, e.g. with the billing frequency.
     *
     * @param string $access
     */
    public function set_access(string $access): void {
        $this->access = $access;
    }
}
