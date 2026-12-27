<?php

declare(strict_types=1);

final class HelpArticles
{
    /** @return list<array{topic:string,q:string,a:string}> */
    public static function all(): array
    {
        return [
            ['topic' => 'register', 'q' => 'How do I open the till?', 'a' => 'Open Register, enter the opening float, and start the session. Sales stay on that till until you count the drawer and close it.'],
            ['topic' => 'register', 'q' => 'How do I park a ticket?', 'a' => 'On Register, tap Park. The ticket is saved on the shop, and you can resume it from Register or from Receipts → Parked.'],
            ['topic' => 'receipts', 'q' => 'How do returns work?', 'a' => 'Open a receipt and request a return. A manager approves it from Receipts → Returns. Approved items go back into stock and points are taken off the customer.'],
            ['topic' => 'payouts', 'q' => 'What should be in the drawer?', 'a' => 'Expected cash is the opening float, plus cash sales, plus pay-ins, minus pay-outs. Count by denomination on Payouts → Cash drawer.'],
            ['topic' => 'payouts', 'q' => 'How do deposits move?', 'a' => 'Bag the cash, mark it picked up when the courier takes it, then mark it banked when it lands. Each step is kept on the deposit.'],
            ['topic' => 'payouts', 'q' => 'Where do I see profit and expenses?', 'a' => 'Open Payouts → Overview for revenue, expenses and net profit. Payouts → Expenses is where you add or delete a spend.'],
            ['topic' => 'members', 'q' => 'How do tiers work?', 'a' => 'Sprout, Grove and Canopy follow lifetime spend. Points are earned on each paid sale at the customer’s current tier rate.'],
            ['topic' => 'archive', 'q' => 'When is a Z-report written?', 'a' => 'Closing the till writes a Z-report for that session. Archive → Closed days lists every closed day, including drawer variance.'],
            ['topic' => 'settings', 'q' => 'Where do receipt options show?', 'a' => 'Receipt settings control the logo, customer points, who served, the footer line, and whether receipts are emailed by default.'],
            ['topic' => 'security', 'q' => 'How does the till PIN work?', 'a' => 'Change your own 4-digit PIN from your profile menu, or reset an employee\'s PIN from Staff → Employees. Three consecutive incorrect PIN attempts lock the account until an admin resets the PIN. If no PIN is set, Unlock still opens the till.'],
            ['topic' => 'security', 'q' => 'What is the activity timeline?', 'a' => 'Sales, refunds, cash moves, stock counts, staff changes, settings and sign-ins are kept for 90 days on Security → Activity.'],
        ];
    }

    /** @return list<string> */
    public static function topics(): array
    {
        return ['register', 'receipts', 'payouts', 'members', 'archive', 'settings', 'security'];
    }
}
