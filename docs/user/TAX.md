# Tax

## What it does

LearnCommerce can charge **one tax rate on every sale**, such as VAT or GST. You choose whether your prices already **include** the tax or whether tax is **added on top** at checkout. The tax shows in the cart, at checkout, on the order and on the receipt.

## Why it matters

- Receipts that show tax separately are what most buyers' accounts teams need.
- Choosing inclusive or exclusive pricing decides whether the price on the shop is the price buyers pay.

Need a different rate per country, EU VAT with reverse charge, India GST or US sales tax by state, or numbered tax invoices? Those are in LearnCommerce Pro.

**In this guide**

1. [Turn tax on](#turn-tax-on)
2. [Inclusive or exclusive](#inclusive-or-exclusive)
3. [How tax is worked out](#how-tax-is-worked-out)
4. [Changing the rate](#changing-the-rate)
5. [Settings explained](#settings-explained)

## Turn tax on

1. Go to **Site administration → Plugins → Local plugins → LearnCommerce → Tax**, or step 3 of the setup wizard.
2. Tick **Charge tax**.
3. Enter the **Tax rate (%)**, such as 20.
4. Enter a **Tax name**, such as VAT or GST. It is the label buyers see.
5. Choose whether **Prices include tax**.
6. Save.

## Inclusive or exclusive

| | Prices include tax (ticked) | Prices exclude tax (unticked) |
|---|---|---|
| Course price 100, tax 20% | Buyer pays **100**; the receipt shows tax of 16.67 | Buyer pays **120**; tax of 20 is added at checkout |
| Good for | Selling to consumers, where prices must include tax | Selling to businesses, or where prices are shown before tax |

## How tax is worked out

1. Add up the course prices (after any sale price).
2. Take off the coupon discount.
3. Work out tax on what is left:
   - **Exclusive:** tax = amount × rate ÷ 100, added to the total.
   - **Inclusive:** tax = amount − amount ÷ (1 + rate ÷ 100); the total stays the same.
4. Amounts are rounded to the currency's decimal places at each step.

Free orders have no tax.

## Changing the rate

Each order stores the rate and the inclusive/exclusive choice that applied when it was placed. Changing the settings affects new orders only; past orders and their receipts stay as they were.

## Settings explained

| Setting | What it does | Default |
|---|---|---|
| Charge tax | Apply the rate to every sale | Off |
| Tax rate (%) | The rate | 0 |
| Tax name | Label shown to buyers, such as VAT | Empty |
| Prices include tax | Inclusive when ticked, exclusive when not | Off |

## Related

- [COUPONS](COUPONS.md) - discounts come off before tax.
- [ORDERS](ORDERS.md#receipts) - tax on receipts.
