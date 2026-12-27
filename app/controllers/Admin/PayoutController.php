<?php

declare(strict_types=1);

final class AdminPayoutController
{
    public function index(): void
    {
        $this->guard();
        $tab = (string) ($_GET['tab'] ?? 'overview');
        if ($tab === 'expenses') {
            $params = $_GET;
            $params['tab'] = 'movements';
            redirect('admin/payouts?' . http_build_query(array_filter($params, 'is_string')));
        }
        if (!in_array($tab, ['tenders', 'drawer', 'deposits', 'overview', 'movements'], true)) {
            $tab = 'overview';
        }
        $defaultRange = $tab === 'tenders' ? 'today' : '7d';
        $range = (string) ($_GET['range'] ?? $defaultRange);
        $ranges = ['today', '7d', '30d'];
        if ($tab === 'movements') {
            $ranges[] = 'all';
        }
        if (!in_array($range, $ranges, true)) {
            $range = $defaultRange;
        }
        $move = (string) ($_GET['move'] ?? '');
        if (!in_array($move, ['in', 'out'], true)) {
            $move = '';
        }
        $session = PosService::openSession();
        [$from, $to] = $this->financeRange($range);
        $finance = $tab === 'overview' ? FinanceService::dashboard($from, $to) : null;
        $categoryFilter = (int) ($_GET['category'] ?? 0);
        layout('admin', 'admin/payouts/index', [
            'categories' => FinanceService::categories(),
            'ledger' => $tab === 'movements' ? CashService::ledger($from, $to) : [],
            'category_filter' => $categoryFilter,
            'timeline' => $tab === 'tenders' ? CashService::tenderTimeline($range) : [],
            'today_tenders' => $tab === 'tenders' ? ($range === 'today' ? null : CashService::tenders('today')) : null,
            'title' => 'Payouts',
            'hide_page_title' => true,
            'tab' => $tab,
            'range' => $range,
            'move' => $move,
            'from' => $from,
            'to' => $to,
            'finance' => $finance,
            'tenders' => CashService::tenders($range),
            'session' => $session,
            'expected' => CashService::expectedCash($session),
            'cash_sales' => $session ? PosService::cashSales((int) $session['id']) : 0,
            'paid_in' => $session ? CashService::sumMoves((int) $session['id'], 'in') : 0,
            'paid_out' => $session ? CashService::sumMoves((int) $session['id'], 'out') : 0,
            'counts' => CashService::counts(null, 20),
            'movements' => CashService::movements($session ? (int) $session['id'] : null, $move),
            'deposits' => CashService::deposits(),
            'denoms' => CashService::denominations(),
        ]);
    }

    public function pay(): void
    {
        $this->guard();
        Csrf::verify();
        try {
            $category = (string) ($_POST['category_id'] ?? '');
            $newCategory = trim((string) ($_POST['new_category'] ?? ''));
            if ($category === 'new' && $newCategory === '') {
                throw new InvalidArgumentException('Enter a category name.');
            }
            CashService::pay(
                (string) ($_POST['direction'] ?? 'in'),
                (int) ($_POST['amount'] ?? 0),
                trim((string) ($_POST['note'] ?? '')),
                (int) $category,
                $category === 'new' ? $newCategory : '',
                (string) ($_POST['method'] ?? 'cash')
            );
            flash('success', 'Cash movement saved.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        $return = (string) ($_POST['return_tab'] ?? 'drawer');
        redirect('admin/payouts?tab=' . ($return === 'movements' ? 'movements' : 'drawer'));
    }

    public function addCategory(): void
    {
        $this->guard();
        Csrf::verify();
        try {
            CashService::addCategory((string) ($_POST['name'] ?? ''));
            flash('success', 'Category saved.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('admin/payouts?tab=movements');
    }

    public function countDrawer(): void
    {
        $this->guard();
        Csrf::verify();
        try {
            $counts = $_POST['denom'] ?? [];
            CashService::saveCount(is_array($counts) ? $counts : []);
            flash('success', 'Drawer count saved.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('admin/payouts?tab=drawer');
    }

    public function deposit(): void
    {
        $this->guard();
        Csrf::verify();
        try {
            CashService::createDeposit((int) ($_POST['amount'] ?? 0), trim((string) ($_POST['reference'] ?? '')));
            flash('success', 'Deposit bagged.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('admin/payouts?tab=deposits');
    }

    public function advanceDeposit(string $id): void
    {
        $this->guard();
        Csrf::verify();
        try {
            CashService::advanceDeposit((int) $id, (string) ($_POST['status'] ?? ''));
            flash('success', 'Deposit updated.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('admin/payouts?tab=deposits');
    }

    private function guard(): void
    {
        Auth::requirePermission('finance.view');
        if (!Auth::requireFeature('finance')) {
            exit;
        }
    }

    /** @return array{0:string,1:string} */
    private function financeRange(string $range): array
    {
        $from = (string) ($_GET['from'] ?? '');
        $to = (string) ($_GET['to'] ?? '');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            return [$from, $to];
        }
        $to = date('Y-m-d');
        $from = match ($range) {
            'today' => $to,
            'all' => '1970-01-01',
            '30d' => date('Y-m-d', strtotime('-29 days')),
            default => date('Y-m-d', strtotime('-6 days')),
        };
        return [$from, $to];
    }
}
