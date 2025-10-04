<?php

namespace Tests\TestSuites;

use PHPUnit\Framework\TestSuite;

/**
 * Custom test suite for Payment Reminders functionality
 * Run with: ./vendor/bin/phpunit --testsuite PaymentReminders
 */
class PaymentRemindersTestSuite
{
    public static function suite()
    {
        $suite = new TestSuite('Payment Reminders');

        // Unit Tests
        $suite->addTestFile(__DIR__ . '/../Unit/Services/PaymentReminderDataCollectorTest.php');
        $suite->addTestFile(__DIR__ . '/../Unit/Services/PaymentReminderLogicTest.php');

        // Integration Tests  
        $suite->addTestFile(__DIR__ . '/../Feature/Commands/ProcessPaymentRemindersCommandTest.php');
        $suite->addTestFile(__DIR__ . '/../Feature/PaymentReminderNotificationTest.php');

        // Performance Tests (optional - only run when needed)
        // $suite->addTestFile(__DIR__ . '/../Performance/PaymentReminderPerformanceTest.php');

        return $suite;
    }
}