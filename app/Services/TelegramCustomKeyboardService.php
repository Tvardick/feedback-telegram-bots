<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class TelegramCustomKeyboardService
{
    /**
     * Add button to the top of existing keyboard
     */
    public function addButtonToTop(array $keyboardData, array $button): array
    {
        $keyboard = $this->prepareKeyboard($keyboardData);

        if (! isset($keyboard['inline_keyboard'])) {
            $keyboard['inline_keyboard'] = [];
        }

        // Add button as first row
        array_unshift($keyboard['inline_keyboard'], [$button]);

        return $keyboard;
    }

    /**
     * Add button to the bottom of existing keyboard
     */
    public function addButtonToBottom(array $keyboardData, array $button): array
    {
        $keyboard = $this->prepareKeyboard($keyboardData);

        if (! isset($keyboard['inline_keyboard'])) {
            $keyboard['inline_keyboard'] = [];
        }

        // Add button as last row
        $keyboard['inline_keyboard'][] = [$button];

        return $keyboard;
    }

    /**
     * Add multiple buttons to the top of existing keyboard
     */
    public function addButtonsToTop(array $keyboardData, array $buttons, int $buttonsPerRow = 1): array
    {
        $keyboard = $this->prepareKeyboard($keyboardData);

        if (! isset($keyboard['inline_keyboard'])) {
            $keyboard['inline_keyboard'] = [];
        }

        // Split buttons into rows
        $buttonRows = array_chunk($buttons, $buttonsPerRow);

        // Add button rows to the top in reverse order to maintain correct order
        foreach (array_reverse($buttonRows) as $row) {
            array_unshift($keyboard['inline_keyboard'], $row);
        }

        return $keyboard;
    }

    /**
     * Add multiple buttons to the bottom of existing keyboard
     */
    public function addButtonsToBottom(array $keyboardData, array $buttons, int $buttonsPerRow = 1): array
    {
        $keyboard = $this->prepareKeyboard($keyboardData);

        if (! isset($keyboard['inline_keyboard'])) {
            $keyboard['inline_keyboard'] = [];
        }

        // Split buttons into rows
        $buttonRows = array_chunk($buttons, $buttonsPerRow);

        // Add button rows to the bottom
        foreach ($buttonRows as $row) {
            $keyboard['inline_keyboard'][] = $row;
        }

        return $keyboard;
    }

    /**
     * Insert button at specific position
     */
    public function insertButtonAtPosition(array $keyboardData, array $button, int $position): array
    {
        $keyboard = $this->prepareKeyboard($keyboardData);

        if (! isset($keyboard['inline_keyboard'])) {
            $keyboard['inline_keyboard'] = [];
        }

        // Insert button row at specific position
        array_splice($keyboard['inline_keyboard'], $position, 0, [[$button]]);

        return $keyboard;
    }

    /**
     * Remove button by callback_data
     */
    public function removeButton(array $keyboardData, string $callbackData): array
    {
        $keyboard = $this->prepareKeyboard($keyboardData);

        if (! isset($keyboard['inline_keyboard'])) {
            return $keyboard;
        }

        foreach ($keyboard['inline_keyboard'] as $rowIndex => $row) {
            foreach ($row as $buttonIndex => $button) {
                if (isset($button['callback_data']) && $button['callback_data'] === $callbackData) {
                    unset($keyboard['inline_keyboard'][$rowIndex][$buttonIndex]);

                    // Remove empty row
                    if (empty($keyboard['inline_keyboard'][$rowIndex])) {
                        unset($keyboard['inline_keyboard'][$rowIndex]);
                    } else {
                        // Reindex buttons in row
                        $keyboard['inline_keyboard'][$rowIndex] = array_values($keyboard['inline_keyboard'][$rowIndex]);
                    }

                    // Reindex rows
                    $keyboard['inline_keyboard'] = array_values($keyboard['inline_keyboard']);
                    break 2;
                }
            }
        }

        return $keyboard;
    }

    /**
     * Replace button text by callback_data
     */
    public function updateButtonText(array $keyboardData, string $callbackData, string $newText): array
    {
        $keyboard = $this->prepareKeyboard($keyboardData);

        if (! isset($keyboard['inline_keyboard'])) {
            return $keyboard;
        }

        foreach ($keyboard['inline_keyboard'] as $rowIndex => $row) {
            foreach ($row as $buttonIndex => $button) {
                if (isset($button['callback_data']) && $button['callback_data'] === $callbackData) {
                    $keyboard['inline_keyboard'][$rowIndex][$buttonIndex]['text'] = $newText;
                    break 2;
                }
            }
        }

        return $keyboard;
    }

    public function updateButtonURL(array $keyboardData, string $callbackData, string $newURL): array
    {
        $keyboard = $this->prepareKeyboard($keyboardData);

        if (! isset($keyboard['inline_keyboard'])) {
            return $keyboard;
        }

        foreach ($keyboard['inline_keyboard'] as $rowIndex => $row) {
            foreach ($row as $buttonIndex => $button) {
                if (isset($button['callback_data']) && $button['callback_data'] === $callbackData) {
                    $keyboard['inline_keyboard'][$rowIndex][$buttonIndex]['url'] = $newURL;
                    break 2;
                } elseif (isset($button['web_app']) && isset($button['web_app']['url'])) {
                    $keyboard['inline_keyboard'][$rowIndex][$buttonIndex]['web_app']['url'] = $newURL;
                    break 2;
                }
            }
        }

        return $keyboard;
    }

    /**
     * Get keyboard as JSON string for Telegram API
     */
    public function toJson(array $keyboard): string
    {
        return json_encode($keyboard);
    }

    /**
     * Get button count in keyboard
     */
    public function getButtonCount(array $keyboardData): int
    {
        $keyboard = $this->prepareKeyboard($keyboardData);

        if (! isset($keyboard['inline_keyboard'])) {
            return 0;
        }

        $count = 0;
        foreach ($keyboard['inline_keyboard'] as $row) {
            $count += count($row);
        }

        return $count;
    }

    /**
     * Check if keyboard has button with specific callback_data
     */
    public function hasButton(array $keyboardData, string $callbackData): bool
    {
        $keyboard = $this->prepareKeyboard($keyboardData);

        if (! isset($keyboard['inline_keyboard'])) {
            return false;
        }

        foreach ($keyboard['inline_keyboard'] as $row) {
            foreach ($row as $button) {
                if (isset($button['callback_data']) && $button['callback_data'] === $callbackData) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Create new keyboard with buttons
     */
    public function createKeyboard(array $buttons, int $buttonsPerRow = 1): array
    {
        $buttonRows = array_chunk($buttons, $buttonsPerRow);

        return [
            'inline_keyboard' => $buttonRows,
        ];
    }

    /**
     * Prepare keyboard data - handle both array and JSON string input
     */
    private function prepareKeyboard(array $keyboardData): array
    {
        // If keyboard data contains a 'keyboard' key with JSON string
        if (isset($keyboardData['keyboard'])) {
            if (is_string($keyboardData['keyboard'])) {
                $decoded = json_decode($keyboardData['keyboard'], true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    return $decoded;
                }
            } elseif (is_array($keyboardData['keyboard'])) {
                return $keyboardData['keyboard'];
            }
        }

        // If keyboard data is already in inline_keyboard format
        if (isset($keyboardData['inline_keyboard'])) {
            return $keyboardData;
        }

        // Log warning if format is not recognized
        Log::warning('TelegramCustomKeyboardService: Unrecognized keyboard format', [
            'keyboard_data' => $keyboardData,
        ]);

        // Return empty keyboard structure
        return ['inline_keyboard' => []];
    }
}
