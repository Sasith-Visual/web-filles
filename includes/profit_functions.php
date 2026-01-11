<?php


function detectTelecomProvider($mobile_number) {
    // Clean the number - remove all non-digits
    $clean_number = preg_replace('/[^0-9]/', '', $mobile_number);
    
    // Remove leading 0, 94, or 0094 for international formats
    if (substr($clean_number, 0, 3) === '094') {
        $clean_number = substr($clean_number, 3);
    } elseif (substr($clean_number, 0, 2) === '94') {
        $clean_number = substr($clean_number, 2);
    } elseif (substr($clean_number, 0, 4) === '0094') {
        $clean_number = substr($clean_number, 4);
    }
    
    // Add back leading 0 for local format
    if (substr($clean_number, 0, 1) !== '0') {
        $clean_number = '0' . $clean_number;
    }
    
    // Now check both 3-digit and 4-digit prefixes
    $prefix3 = substr($clean_number, 0, 3);
    $prefix4 = substr($clean_number, 0, 4);
    
    // Check 4-digit prefixes FIRST (0117, 0114)
    switch($prefix4) {
        case '0117':
        case '0114':
            return ['provider' => 'dialog', 'profit_percentage' => 4.00];
    }
    
    // Check 3-digit prefixes
    switch($prefix3) {
        case '074':
        case '076':
        case '077':
        case '033':
        case '021':
        case '091':
        case '096':
        case '092':
        case '081':
        case '086':
        case '082':                
            return ['provider' => 'dialog', 'profit_percentage' => 4.00];
        case '078':
        case '072':
            return ['provider' => 'hutch', 'profit_percentage' => 6.00];
        case '070':
        case '071':
            return ['provider' => 'mobitel', 'profit_percentage' => 5.00];
        case '075':
            return ['provider' => 'airtel', 'profit_percentage' => 5.00];
        default:
            return ['provider' => 'unknown', 'profit_percentage' => 0.00];
    }
}

/**
 * Calculate profit distribution - CORRECT VERSION
 * 30% to CUSTOMER's personal income (person who made transaction)
 * 15% to REFERRER's group income (person who referred the customer)
 * 20% to family income (divided by 700 shares)
 * 35% remaining (30% company, 5% CSR)
 */
/**
 * Calculate profit distribution - UPDATED CORRECT VERSION
 * 30% to CUSTOMER's personal income (person who made transaction)
 * 15% to REFERRER's group income (person who referred the customer)
 * 20% to family income (divided by 700 shares)
 * 30% to company profit
 * 5% to CSR fund
 */
function calculateProfitDistribution($amount, $profit_percentage) {
    // Total profit from transaction
    $total_profit = ($amount * $profit_percentage) / 100;
    
    // Correct distribution percentages
    $customer_personal = $total_profit * 0.30;     // 30% to CUSTOMER
    $referrer_group = $total_profit * 0.15;       // 15% to REFERRER's group
    $family_income = $total_profit * 0.20;        // 20% to family income
    $company_profit = $total_profit * 0.30;       // 30% to company
    $csr_contribution = $total_profit * 0.05;     // 5% to CSR
    
    return [
        'total_profit' => $total_profit,
        'customer_personal' => $customer_personal,
        'referrer_group' => $referrer_group,
        'family_income' => $family_income,
        'company_profit' => $company_profit,      // Direct 30%, not from "remaining"
        'csr_contribution' => $csr_contribution   // Direct 5%, not from "remaining"
    ];
}

/**
 * Distribute profit after transaction approval - CORRECT VERSION
 */
/**
 * Distribute profit after transaction approval - UPDATED CORRECT VERSION
 */
function distributeProfit($db, $transaction_id, $user_id, $amount, $profit_percentage, $telecom_provider) {
    try {
        $db->beginTransaction();
        
        // Get user details including referrer
        $stmt = $db->prepare("
            SELECT u.*, r.id as referrer_id, r.username as referrer_name 
            FROM users u 
            LEFT JOIN users r ON u.reference_number = r.referral_code 
            WHERE u.id = ?
        ");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            throw new Exception("User not found");
        }
        
        // Calculate profit distribution with CORRECT percentages
        $distribution = calculateProfitDistribution($amount, $profit_percentage);
        
        // Get today's expenses
        $stmt = $db->prepare("SELECT COALESCE(SUM(amount), 0) as total_expenses FROM daily_expenses WHERE expense_date = CURDATE()");
        $stmt->execute();
        $expenses_data = $stmt->fetch(PDO::FETCH_ASSOC);
        $daily_expenses = $expenses_data['total_expenses'];
        
        // Apply 30% expense reduction to company profit (as requested)
        $expense_reduction = $daily_expenses * 0.30;
        $company_profit_after_expenses = max(0, $distribution['company_profit'] - $expense_reduction);
        
        // Calculate share price increase (divide by 700 shares) from company profit after expenses
        $share_price_increase = $company_profit_after_expenses / 700;
        
        // Calculate family income per share (20% divided by 700 shares)
        $family_income_per_share = $distribution['family_income'] / 700;
        
        // 1. Update CUSTOMER's personal income (30%)
        $stmt = $db->prepare("UPDATE users SET personal_income = personal_income + ? WHERE id = ?");
        $stmt->execute([$distribution['customer_personal'], $user_id]);
        
        // 2. Update REFERRER's group income (15%) if exists
        if ($user['referrer_id']) {
            $stmt = $db->prepare("UPDATE users SET group_income = group_income + ? WHERE id = ?");
            $stmt->execute([$distribution['referrer_group'], $user['referrer_id']]);
        } else {
            // If no referrer, this amount goes to company profit
            $company_profit_after_expenses += $distribution['referrer_group'];
        }
        
        // 3. Update family income for ALL users with shares > 0
        $stmt = $db->prepare("UPDATE users SET family_income = family_income + ? WHERE shares > 0");
        $stmt->execute([$family_income_per_share]);
        
        // 4. Update share price (from company profit after 30% expense reduction)
        $stmt = $db->prepare("UPDATE shares_price SET price = price + ?, updated_at = NOW() WHERE id = 1");
        $stmt->execute([$share_price_increase]);
        
        // 5. Add to CSR fund (5% of total profit)
        $stmt = $db->prepare("SELECT COALESCE(balance, 0) as current_balance FROM csr_fund ORDER BY id DESC LIMIT 1");
        $stmt->execute();
        $csr_balance_result = $stmt->fetch(PDO::FETCH_ASSOC);
        $current_csr_balance = $csr_balance_result ? $csr_balance_result['current_balance'] : 0;
        
        $new_csr_balance = $current_csr_balance + $distribution['csr_contribution'];
        
        $stmt = $db->prepare("
            INSERT INTO csr_fund (transaction_id, amount, description, balance) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([
            $transaction_id,
            $distribution['csr_contribution'],
            "Transaction #$transaction_id - $telecom_provider reload",
            $new_csr_balance
        ]);
        
        // 6. Record company profit with expense deduction
        $stmt = $db->prepare("
            INSERT INTO company_profit (transaction_id, amount, expenses_deducted, net_profit, share_price_increase, description) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $transaction_id,
            $distribution['company_profit'],
            $expense_reduction,
            $company_profit_after_expenses,
            $share_price_increase,
            "Transaction #$transaction_id - $telecom_provider reload - Daily expenses: LKR " . number_format($daily_expenses, 2)
        ]);
        
        // 7. Log profit distribution with CORRECT labels
        $stmt = $db->prepare("
            INSERT INTO profit_distribution (
                transaction_id, user_id, amount, provider_type, profit_percentage, profit_amount,
                customer_personal_income, referrer_user_id, referrer_group_income,
                family_income_per_share, family_income_total, company_profit_before_expenses,
                company_profit_after_expenses, csr_contribution, daily_expenses_deducted, share_price_increase
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $transaction_id,
            $user_id,
            $amount,
            $telecom_provider,
            $profit_percentage,
            $distribution['total_profit'],
            $distribution['customer_personal'],
            $user['referrer_id'] ?: null,
            $user['referrer_id'] ? $distribution['referrer_group'] : 0,
            $family_income_per_share,
            $distribution['family_income'],
            $distribution['company_profit'],           // Before expense reduction
            $company_profit_after_expenses,           // After 30% expense reduction
            $distribution['csr_contribution'],
            $expense_reduction,
            $share_price_increase
        ]);
        
        // Update transaction with profit amount
        $stmt = $db->prepare("UPDATE transactions SET profit_amount = ? WHERE id = ?");
        $stmt->execute([$distribution['total_profit'], $transaction_id]);
        
        $db->commit();
        
        return [
            'success' => true,
            'distribution' => $distribution,
            'customer_id' => $user_id,
            'customer_personal_income' => $distribution['customer_personal'],
            'referrer_id' => $user['referrer_id'],
            'referrer_group_income' => $user['referrer_id'] ? $distribution['referrer_group'] : 0,
            'family_income_per_share' => $family_income_per_share,
            'share_price_increase' => $share_price_increase,
            'daily_expenses' => $daily_expenses,
            'expense_reduction' => $expense_reduction,
            'company_profit_before_expenses' => $distribution['company_profit'],
            'company_profit_after_expenses' => $company_profit_after_expenses,
            'message' => 'Profit distributed successfully'
        ];
        
    } catch (Exception $e) {
        $db->rollBack();
        error_log("Profit distribution error: " . $e->getMessage());
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

/**
 * Get profit summary for a specific date
 */
function getProfitSummary($db, $date) {
    try {
        // Get distribution summary for the date
        $stmt = $db->prepare("
            SELECT 
                COUNT(*) as transaction_count,
                COALESCE(SUM(profit_amount), 0) as total_profit,
                COALESCE(SUM(customer_personal_income), 0) as total_customer_personal,
                COALESCE(SUM(referrer_group_income), 0) as total_referrer_group,
                COALESCE(SUM(family_income_total), 0) as total_family_income,
                COALESCE(SUM(company_profit), 0) as total_company_profit,
                COALESCE(SUM(csr_contribution), 0) as total_csr,
                COALESCE(SUM(share_price_increase), 0) as total_share_increase
            FROM profit_distribution 
            WHERE DATE(created_at) = ?
        ");
        $stmt->execute([$date]);
        $summary = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Get daily expenses
        $stmt = $db->prepare("
            SELECT COALESCE(SUM(amount), 0) as total_expenses 
            FROM daily_expenses 
            WHERE expense_date = ?
        ");
        $stmt->execute([$date]);
        $expenses = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Get CSR balance
        $stmt = $db->query("SELECT COALESCE(balance, 0) as balance FROM csr_fund ORDER BY id DESC LIMIT 1");
        $csr_balance = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return [
            'success' => true,
            'summary' => $summary,
            'expenses' => $expenses,
            'csr_balance' => $csr_balance ? $csr_balance['balance'] : 0
        ];
        
    } catch (Exception $e) {
        error_log("Profit summary error: " . $e->getMessage());
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

// welfare shop profit functions can be added here in the future

/**
 * Calculate and distribute profit for welfare orders
 */
function distributeWelfareProfit($db, $order_id, $user_id, $total_profit, $total_amount) {
    try {
        $db->beginTransaction();
        
        // Get user details including referrer
        $stmt = $db->prepare("
            SELECT u.*, r.id as referrer_id, r.username as referrer_name 
            FROM users u 
            LEFT JOIN users r ON u.reference_number = r.referral_code 
            WHERE u.id = ?
        ");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            throw new Exception("User not found");
        }
        
        // Calculate profit distribution with CORRECT percentages
        $customer_personal = $total_profit * 0.30;     // 30% to CUSTOMER
        $referrer_group = $total_profit * 0.15;       // 15% to REFERRER's group
        $family_income = $total_profit * 0.20;        // 20% to family income
        $company_profit = $total_profit * 0.30;       // 30% to company
        $csr_contribution = $total_profit * 0.05;     // 5% to CSR
        
        // Get today's expenses
        $stmt = $db->prepare("SELECT COALESCE(SUM(amount), 0) as total_expenses FROM daily_expenses WHERE expense_date = CURDATE()");
        $stmt->execute();
        $expenses_data = $stmt->fetch(PDO::FETCH_ASSOC);
        $daily_expenses = $expenses_data['total_expenses'];
        
        // Apply 30% expense reduction to company profit (as requested)
        $expense_reduction = $daily_expenses * 0.30;
        $company_profit_after_expenses = max(0, $company_profit - $expense_reduction);
        
        // Calculate share price increase (divide by 700 shares) from company profit after expenses
        $share_price_increase = $company_profit_after_expenses / 700;
        
        // Calculate family income per share (20% divided by 700 shares)
        $family_income_per_share = $family_income / 700;
        
        // 1. Update CUSTOMER's personal income (30%)
        $stmt = $db->prepare("UPDATE users SET personal_income = personal_income + ? WHERE id = ?");
        $stmt->execute([$customer_personal, $user_id]);
        
        // 2. Update REFERRER's group income (15%) if exists
        if ($user['referrer_id']) {
            $stmt = $db->prepare("UPDATE users SET group_income = group_income + ? WHERE id = ?");
            $stmt->execute([$referrer_group, $user['referrer_id']]);
        } else {
            // If no referrer, this amount goes to company profit
            $company_profit_after_expenses += $referrer_group;
        }
        
        // 3. Update family income for ALL users with shares > 0
        $stmt = $db->prepare("UPDATE users SET family_income = family_income + ? WHERE shares > 0");
        $stmt->execute([$family_income_per_share]);
        
        // 4. Update share price (from company profit after 30% expense reduction)
        $stmt = $db->prepare("UPDATE shares_price SET price = price + ?, updated_at = NOW() WHERE id = 1");
        $stmt->execute([$share_price_increase]);
        
        // 5. Add to CSR fund (5% of total profit)
        $stmt = $db->prepare("SELECT COALESCE(balance, 0) as current_balance FROM csr_fund ORDER BY id DESC LIMIT 1");
        $stmt->execute();
        $csr_balance_result = $stmt->fetch(PDO::FETCH_ASSOC);
        $current_csr_balance = $csr_balance_result ? $csr_balance_result['current_balance'] : 0;
        
        $new_csr_balance = $current_csr_balance + $csr_contribution;
        
        $stmt = $db->prepare("
            INSERT INTO csr_fund (transaction_id, amount, description, balance) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([
            $order_id,
            $csr_contribution,
            "Welfare Order #$order_id profit",
            $new_csr_balance
        ]);
        
        // 6. Record company profit with expense deduction
        $stmt = $db->prepare("
            INSERT INTO company_profit (transaction_id, amount, expenses_deducted, net_profit, share_price_increase, description) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $order_id,
            $company_profit,
            $expense_reduction,
            $company_profit_after_expenses,
            $share_price_increase,
            "Welfare Order #$order_id - Daily expenses: LKR " . number_format($daily_expenses, 2)
        ]);
        
        // 7. Log profit distribution with CORRECT labels
        $stmt = $db->prepare("
            INSERT INTO profit_distribution (
                transaction_id, user_id, amount, provider_type, profit_percentage, profit_amount,
                customer_personal_income, referrer_user_id, referrer_group_income,
                family_income_per_share, family_income_total, company_profit_before_expenses,
                company_profit_after_expenses, csr_contribution, daily_expenses_deducted, share_price_increase
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $order_id,
            $user_id,
            $total_amount, // Order total amount
            'welfare',
            100.00, // Profit percentage is 100% since profit is already calculated
            $total_profit,
            $customer_personal,
            $user['referrer_id'] ?: null,
            $user['referrer_id'] ? $referrer_group : 0,
            $family_income_per_share,
            $family_income,
            $company_profit,           // Before expense reduction
            $company_profit_after_expenses,           // After 30% expense reduction
            $csr_contribution,
            $expense_reduction,
            $share_price_increase
        ]);
        
        $db->commit();
        
        return [
            'success' => true,
            'customer_personal_income' => $customer_personal,
            'referrer_group_income' => $user['referrer_id'] ? $referrer_group : 0,
            'family_income_per_share' => $family_income_per_share,
            'share_price_increase' => $share_price_increase,
            'company_profit' => $company_profit_after_expenses,
            'csr_contribution' => $csr_contribution
        ];
        
    } catch (Exception $e) {
        $db->rollBack();
        error_log("Welfare profit distribution error: " . $e->getMessage());
        return ['success' => false, 'error' => $e->getMessage()];
    }
}



