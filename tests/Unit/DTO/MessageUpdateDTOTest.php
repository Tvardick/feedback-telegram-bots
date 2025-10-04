<?php

namespace Tests\Unit\DTO;

use App\DTO\Telegram\MessageUpdateDTO;
use App\DTO\Telegram\TelegramUserDTO;
use Tests\TestCase;

class MessageUpdateDTOTest extends TestCase
{
    public function test_it_detects_private_chat()
    {
        // Arrange
        $userDTO = new TelegramUserDTO(12345, 'John', 'john_doe');
        $messageDTO = new MessageUpdateDTO(
            update_id: 1,
            from: $userDTO,
            chat_id: 12345,
            message_id: 1,
            text: 'Hello',
            chat_type: 'private'
        );

        // Act & Assert
        $this->assertTrue($messageDTO->isPrivateChat());
        $this->assertFalse($messageDTO->isGroupChat());
        $this->assertEquals('private', $messageDTO->getChatType());
    }

    public function test_it_detects_group_chat()
    {
        // Arrange
        $userDTO = new TelegramUserDTO(12345, 'John', 'john_doe');
        $messageDTO = new MessageUpdateDTO(
            update_id: 1,
            from: $userDTO,
            chat_id: -100123456789,
            message_id: 1,
            text: 'Hello',
            chat_type: 'group'
        );

        // Act & Assert
        $this->assertTrue($messageDTO->isGroupChat());
        $this->assertFalse($messageDTO->isPrivateChat());
        $this->assertEquals('group', $messageDTO->getChatType());
    }

    public function test_it_detects_supergroup_chat()
    {
        // Arrange
        $userDTO = new TelegramUserDTO(12345, 'John', 'john_doe');
        $messageDTO = new MessageUpdateDTO(
            update_id: 1,
            from: $userDTO,
            chat_id: -100123456789,
            message_id: 1,
            text: 'Hello',
            chat_type: 'supergroup'
        );

        // Act & Assert
        $this->assertTrue($messageDTO->isGroupChat());
        $this->assertFalse($messageDTO->isPrivateChat());
        $this->assertEquals('supergroup', $messageDTO->getChatType());
    }

    public function test_get_group_chat_id_returns_chat_id_for_groups()
    {
        // Arrange
        $userDTO = new TelegramUserDTO(12345, 'John', 'john_doe');
        $messageDTO = new MessageUpdateDTO(
            update_id: 1,
            from: $userDTO,
            chat_id: -100123456789,
            message_id: 1,
            text: 'Hello',
            chat_type: 'supergroup'
        );

        // Act & Assert
        $this->assertEquals(-100123456789, $messageDTO->getGroupChatID());
    }

    public function test_get_group_chat_id_returns_null_for_private_chats()
    {
        // Arrange
        $userDTO = new TelegramUserDTO(12345, 'John', 'john_doe');
        $messageDTO = new MessageUpdateDTO(
            update_id: 1,
            from: $userDTO,
            chat_id: 12345,
            message_id: 1,
            text: 'Hello',
            chat_type: 'private'
        );

        // Act & Assert
        $this->assertNull($messageDTO->getGroupChatID());
    }

    public function test_to_array_includes_chat_type()
    {
        // Arrange
        $userDTO = new TelegramUserDTO(12345, 'John', 'john_doe');
        $messageDTO = new MessageUpdateDTO(
            update_id: 1,
            from: $userDTO,
            chat_id: -100123456789,
            message_id: 1,
            text: 'Hello',
            chat_type: 'supergroup'
        );

        // Act
        $array = $messageDTO->toArray();

        // Assert
        $this->assertEquals('supergroup', $array['chat_type']);
        $this->assertArrayHasKey('chat_type', $array);
    }

    public function test_it_handles_null_text()
    {
        // Arrange
        $userDTO = new TelegramUserDTO(12345, 'John', 'john_doe');
        $messageDTO = new MessageUpdateDTO(
            update_id: 1,
            from: $userDTO,
            chat_id: 12345,
            message_id: 1,
            text: null,
            chat_type: 'private'
        );

        // Act & Assert
        $this->assertNull($messageDTO->getText());
        $this->assertFalse($messageDTO->hasText());
        $this->assertFalse($messageDTO->isCommand());
        $this->assertEquals('', $messageDTO->getCommand());
    }

    public function test_it_handles_empty_text()
    {
        // Arrange
        $userDTO = new TelegramUserDTO(12345, 'John', 'john_doe');
        $messageDTO = new MessageUpdateDTO(
            update_id: 1,
            from: $userDTO,
            chat_id: 12345,
            message_id: 1,
            text: '',
            chat_type: 'private'
        );

        // Act & Assert
        $this->assertEquals('', $messageDTO->getText());
        $this->assertFalse($messageDTO->hasText());
        $this->assertFalse($messageDTO->isCommand());
    }

    public function test_it_handles_media_messages()
    {
        // Arrange
        $userDTO = new TelegramUserDTO(12345, 'John', 'john_doe');
        $messageDTO = new MessageUpdateDTO(
            update_id: 1,
            from: $userDTO,
            chat_id: 12345,
            message_id: 1,
            text: null, // Media message without text
            chat_type: 'private',
            photo: [['file_id' => 'photo123']]
        );

        // Act & Assert
        $this->assertNull($messageDTO->getText());
        $this->assertFalse($messageDTO->hasText());
        $this->assertTrue($messageDTO->hasMedia());
        $this->assertEquals('photo', $messageDTO->getMediaType());
        $this->assertFalse($messageDTO->isCommand());
    }
}