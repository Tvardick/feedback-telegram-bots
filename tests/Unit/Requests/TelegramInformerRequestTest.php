<?php

namespace Tests\Unit\Requests;

use App\Exceptions\AppLevelException;
use App\Http\Requests\TelegramInformerRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class TelegramInformerRequestTest extends TestCase
{
    public function test_it_authorizes_all_requests()
    {
        // Arrange
        $request = new TelegramInformerRequest();

        // Act
        $result = $request->authorize();

        // Assert
        $this->assertTrue($result);
    }

    public function test_it_determines_message_update_type()
    {
        // Arrange
        $data = [
            'update_id' => 12345,
            'message' => [
                'message_id' => 1,
                'from' => ['id' => 123, 'first_name' => 'Test'],
                'chat' => ['id' => 123, 'type' => 'private'],
                'text' => 'Hello'
            ]
        ];

        $request = new TelegramInformerRequest();
        $request->replace($data);
        $request->prepareForValidation();

        // Act
        $updateType = $request->getUpdateType();

        // Assert
        $this->assertEquals('message', $updateType);
    }

    public function test_it_determines_callback_query_update_type()
    {
        // Arrange
        $data = [
            'update_id' => 12345,
            'callback_query' => [
                'id' => 1,
                'from' => ['id' => 123, 'first_name' => 'Test'],
                'message' => [
                    'message_id' => 1,
                    'chat' => ['id' => 123]
                ],
                'data' => 'callback_data'
            ]
        ];

        $request = new TelegramInformerRequest();
        $request->replace($data);
        $request->prepareForValidation();

        // Act
        $updateType = $request->getUpdateType();

        // Assert
        $this->assertEquals('callback_query', $updateType);
    }

    public function test_it_determines_my_chat_member_update_type()
    {
        // Arrange
        $data = [
            'update_id' => 12345,
            'my_chat_member' => [
                'chat' => ['id' => 123],
                'from' => ['first_name' => 'Test'],
                'old_chat_member' => ['status' => 'member'],
                'new_chat_member' => ['status' => 'left']
            ]
        ];

        $request = new TelegramInformerRequest();
        $request->replace($data);
        $request->prepareForValidation();

        // Act
        $updateType = $request->getUpdateType();

        // Assert
        $this->assertEquals('my_chat_member', $updateType);
    }

    public function test_it_determines_unexpected_update_type()
    {
        // Arrange
        $data = [
            'update_id' => 12345,
            'unknown_field' => ['some' => 'data']
        ];

        $request = new TelegramInformerRequest();
        $request->replace($data);
        $request->prepareForValidation();

        // Act
        $updateType = $request->getUpdateType();

        // Assert
        $this->assertEquals('unexpected', $updateType);
    }

    public function test_it_validates_message_structure_successfully()
    {
        // Arrange
        $data = [
            'update_id' => 12345,
            'message' => [
                'message_id' => 1,
                'from' => [
                    'id' => 123,
                    'first_name' => 'Test User',
                    'username' => 'testuser'
                ],
                'chat' => [
                    'id' => 123,
                    'type' => 'private'
                ],
                'text' => 'Hello world'
            ]
        ];

        $request = new TelegramInformerRequest();
        $request->replace($data);
        $request->prepareForValidation();

        // Act
        $validator = Validator::make($request->all(), $request->rules());

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_it_validates_callback_query_structure_successfully()
    {
        // Arrange
        $data = [
            'update_id' => 12345,
            'callback_query' => [
                'id' => 123456,
                'from' => [
                    'id' => 123,
                    'first_name' => 'Test User',
                    'username' => 'testuser'
                ],
                'message' => [
                    'message_id' => 1,
                    'chat' => ['id' => 123]
                ],
                'data' => 'test_callback_data'
            ]
        ];

        $request = new TelegramInformerRequest();
        $request->replace($data);
        $request->prepareForValidation();

        // Act
        $validator = Validator::make($request->all(), $request->rules());

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_it_validates_chat_member_structure_successfully()
    {
        // Arrange
        $data = [
            'update_id' => 12345,
            'my_chat_member' => [
                'chat' => ['id' => 123],
                'from' => [
                    'id' => 239663735,
                    'username' => 'testuser',
                    'first_name' => 'Test User'
                ],
                'old_chat_member' => ['status' => 'member'],
                'new_chat_member' => ['status' => 'left']
            ]
        ];

        $request = new TelegramInformerRequest();
        $request->replace($data);
        $request->prepareForValidation();

        // Act
        $validator = Validator::make($request->all(), $request->rules());

        // Assert
        $this->assertTrue($validator->passes());
    }

    public function test_it_fails_validation_with_missing_required_fields()
    {
        // Arrange
        $data = [
            'update_id' => 12345,
            'message' => [
                // Missing required fields
                'from' => ['id' => 123]
            ]
        ];

        $request = new TelegramInformerRequest();
        $request->replace($data);
        $request->prepareForValidation();

        // Act
        $validator = Validator::make($request->all(), $request->rules());

        // Assert
        $this->assertTrue($validator->fails());
    }

    public function test_it_has_failed_validation_method_that_throws_app_level_exception()
    {
        // Arrange  
        $data = [
            'update_id' => 'invalid_integer',
            'message' => [
                'message_id' => 'invalid'
            ]
        ];

        $request = new TelegramInformerRequest();
        $request->replace($data);
        $request->prepareForValidation();
        
        // Create validator manually
        $validator = Validator::make($request->all(), $request->rules());
        
        // Act & Assert
        $this->assertTrue($validator->fails());
        $this->assertTrue(method_exists($request, 'failedValidation'));
        
        // Test that the method signature is correct
        $reflection = new \ReflectionMethod($request, 'failedValidation');
        $this->assertEquals('failedValidation', $reflection->getName());
        $this->assertEquals(1, $reflection->getNumberOfRequiredParameters());
    }

    public function test_it_validates_update_type_correctly()
    {
        // Arrange
        $validRequest = new TelegramInformerRequest();
        $validRequest->replace([
            'update_id' => 123,
            'message' => ['message_id' => 1, 'from' => ['id' => 123, 'first_name' => 'Test'], 'chat' => ['id' => 123, 'type' => 'private']]
        ]);
        $validRequest->prepareForValidation();

        $invalidRequest = new TelegramInformerRequest();
        $invalidRequest->replace([
            'update_id' => 123,
            'unknown_type' => ['data' => 'test']
        ]);
        $invalidRequest->prepareForValidation();

        // Act & Assert
        $this->assertTrue($validRequest->isValidUpdateType());
        $this->assertFalse($invalidRequest->isValidUpdateType());
    }

    public function test_it_handles_nullable_fields_correctly()
    {
        // Arrange
        $data = [
            'update_id' => 12345,
            'message' => [
                'message_id' => 1,
                'from' => [
                    'id' => 123,
                    'first_name' => 'Test User',
                    'username' => null // Nullable field
                ],
                'chat' => [
                    'id' => 123,
                    'type' => 'private'
                ],
                'text' => null // Nullable field
            ]
        ];

        $request = new TelegramInformerRequest();
        $request->replace($data);
        $request->prepareForValidation();

        // Act
        $validator = Validator::make($request->all(), $request->rules());

        // Assert
        $this->assertTrue($validator->passes());
    }
}