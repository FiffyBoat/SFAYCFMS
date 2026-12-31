<?php

namespace App\Http\Controllers;

use App\Models\Receipt;
use App\Support\QrCodeSvg;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReceiptDownloadController extends Controller
{
    public function __invoke(Request $request, Receipt $receipt): View
    {
        $receipt->load([
            'payment.member',
            'payment.paymentAllocations.duesAssessment',
            'income.member',
            'income.category',
        ]);

        $payment = $receipt->payment;
        $income = $receipt->income;
        $member = $payment?->member ?? $income?->member;
        $isSharedView = $request->routeIs('receipts.shared');

        if (! $isSharedView) {
            $user = $request->user();
            $isOwner = $member !== null && $user?->member?->getKey() === $member->getKey();
            abort_unless($user !== null && ($isOwner || $user->can('payments.view')), 403);
        }

        $shareUrl = $receipt->shareUrl();
        $whatsappUrl = $receipt->whatsappShareUrl();
        $qrSvg = QrCodeSvg::render($shareUrl, 128);

        $allocations = $payment?->paymentAllocations ?? collect();

        return view('portal.receipt', [
            'receipt' => $receipt,
            'payment' => $payment,
            'income' => $income,
            'member' => $member,
            'allocations' => $allocations,
            'isSharedView' => $isSharedView,
            'shareUrl' => $shareUrl,
            'whatsappUrl' => $whatsappUrl,
            'qrSvg' => $qrSvg,
        ]);
    }
}
