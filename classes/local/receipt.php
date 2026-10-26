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
 * PDF receipts with the store's branding.
 *
 * @package    local_learncommerce
 * @author     DualCube <admin@dualcube.com>
 * @copyright  2026 DualCube Team(https://dualcube.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_learncommerce\local;

/**
 * PDF receipts with the store's branding.
 */
class receipt {
    /**
     * Download file name, e.g. "receipt-LC-000042.pdf".
     *
     * @param \stdClass $order
     * @return string
     */
    public static function get_filename(\stdClass $order): string {
        return 'receipt-' . order_manager::reference($order) . '.pdf';
    }

    /**
     * Build the receipt PDF for a completed or refunded order.
     *
     * @param \stdClass $order
     * @return \pdf
     */
    public static function create_pdf(\stdClass $order): \pdf {
        global $CFG, $OUTPUT;

        require_once($CFG->libdir . '/pdflib.php');

        $buyer = $order->userid ? \core_user::get_user($order->userid) : null;
        $data = order_manager::export_order($order);
        $data['storename'] = store::get_name();
        $data['storeaddress'] = nl2br(s((string) store::config('storeaddress')));
        $data['footer'] = s((string) store::config('receiptfooter'));
        $data['buyername'] = $buyer ? fullname($buyer) : get_string('deleteduser', 'local_learncommerce');
        $data['buyeremail'] = $buyer ? $buyer->email : '';
        $data['accent'] = store::get_accent_color();

        $pdf = new \pdf();
        $pdf->SetCreator(store::get_name());
        $pdf->SetAuthor(store::get_name());
        $pdf->SetTitle(get_string('receipt', 'local_learncommerce') . ' ' . $data['reference']);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(18, 18, 18);
        $pdf->SetAutoPageBreak(true, 18);
        $pdf->SetFont('helvetica', '', 10);
        $pdf->AddPage();

        $logo = store::get_logo_file();

        if ($logo && in_array($logo->get_mimetype(), ['image/png', 'image/jpeg', 'image/gif'], true)) {
            $pdf->Image('@' . $logo->get_content(), 18, 16, 0, 16);
            $pdf->SetY(36);
        }

        $pdf->writeHTML($OUTPUT->render_from_template('local_learncommerce/receipt_pdf', $data));

        return $pdf;
    }
}
