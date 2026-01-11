<?php
require_once 'includes/config.php';

echo "<h2>Profit Calculation Verification</h2>";

// Test cases
$test_cases = [
    ['amount' => 1000, 'provider' => 'dialog', 'percentage' => 4],
    ['amount' => 1000, 'provider' => 'hutch', 'percentage' => 6],
    ['amount' => 1000, 'provider' => 'mobitel', 'percentage' => 5],
    ['amount' => 1000, 'provider' => 'airtel', 'percentage' => 5],
];

foreach ($test_cases as $test) {
    echo "<h3>Test: LKR " . number_format($test['amount'], 2) . " - " . ucfirst($test['provider']) . " (" . $test['percentage'] . "%)</h3>";
    
    $profit = ($test['amount'] * $test['percentage']) / 100;
    echo "Total Profit: LKR " . number_format($profit, 2) . "<br>";
    
    // Correct distribution
    $customer_personal = $profit * 0.30;
    $referrer_group = $profit * 0.15;
    $family_income = $profit * 0.20;
    $remaining = $profit * 0.35;
    
    $company_profit = $remaining * 0.30;
    $csr_contribution = $remaining * 0.05;
    
    echo "<strong>CORRECTED DISTRIBUTION:</strong><br>";
    echo "1. Customer Personal Income (30%): LKR " . number_format($customer_personal, 2) . "<br>";
    echo "2. Referrer Group Income (15%): LKR " . number_format($referrer_group, 2) . "<br>";
    echo "3. Family Income (20%): LKR " . number_format($family_income, 2) . "<br>";
    echo "4. Remaining (35%): LKR " . number_format($remaining, 2) . "<br>";
    echo "   a) Company Profit (30% of remaining): LKR " . number_format($company_profit, 2) . "<br>";
    echo "   b) CSR Contribution (5% of remaining): LKR " . number_format($csr_contribution, 2) . "<br>";
    
    // Verify total
    $total_check = $customer_personal + $referrer_group + $family_income + $company_profit + $csr_contribution;
    echo "Total Check: LKR " . number_format($total_check, 2) . " vs LKR " . number_format($profit, 2);
    echo " → " . ($total_check == $profit ? "✓ CORRECT" : "✗ INCORRECT") . "<br><br>";
}

echo "<h3>Summary of Correct Distribution:</h3>";
echo "1. <strong>30% → Customer's Personal Income</strong> (person who made the transaction)<br>";
echo "2. <strong>15% → Referrer's Group Income</strong> (person who referred the customer)<br>";
echo "3. <strong>20% → Family Income</strong> (divided by 700 shares)<br>";
echo "4. <strong>35% remaining → 30% to Company, 5% to CSR</strong><br>";
echo "5. <strong>Company Profit - 30% of Daily Expenses = Share Price Increase / 700</strong>";
?>