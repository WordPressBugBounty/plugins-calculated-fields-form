<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

if ( ! class_exists( 'CPCFF_AI_REQUESTS' ) ) {
    class CPCFF_AI_REQUESTS {
        // Static properties.
        private static $contexts = [
            'form-generation'    => 'cff_ai_form_generator',
            'ai-assistant'       => 'cff_ai_assistant'
        ];
        private static $models;
        private static $default_provider = 'gemini';
        private static $default_model;

        // Instance properties.
        private $api_key;
        private $api_provider;
        private $model;
        private $temperature;
        private $max_tokens = 8000;
        private $timeout = 180;

        private $retry_flag = true;
        private $min_useful_output = 10; // Minimum characters to consider useful output for "fieldnameX"

        private $error_mssgs;

        // Constructor.
        public function __construct($api_key, $provider, $model, $temperature = null, $max_tokens = null) {

            // Initialize error messages
            $this->error_mssgs = [
                'insufficientTokens' => 'Request too complex for current token limit (%s tokens). The AI exhausted tokens during processing. Please try: 1) Simplify your request, or 2) Break the task into smaller parts.'
            ];

            self::init_models();
            if ( ! isset(self::$models[$provider]) ) {
                $this->error_mssgs['invalidProvider'] = 'Invalid provider: ' . $provider;
                $provider = self::$default_provider;
            }
            if ( ! isset(self::$models[$provider]['models'][$model]) ) $model = self::$models[$provider]['default_model'];

            // Intialize with API key, provider, model, and optional parameters
            $this->api_key = $api_key;
            $this->api_provider = $provider;
            $this->model = $model;
            $this->temperature = $temperature;
            $this->max_tokens = max($this->max_tokens, $max_tokens, self::$models[$provider]['models'][$model]['max_tokens']);
        }

        // Static methods.

        private static function init_models() {
            if (self::$models === null) {
                self::$models = [
                    'openai' => [
                        'title' => esc_html__('OpenAI', 'calculated-fields-form'),
                        'default_model' => 'gpt-6-luna',
                        'api_key_url' => 'https://platform.openai.com/api-keys',
						'models' => [
							'gpt-6.3-astra' => [
								'title'           => esc_html__('GPT-6.3 Astra (Most Capable)', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant'    => true,
								'max_tokens'      => 128000
							],
							'gpt-6.2-astra' => [
								'title'           => esc_html__('GPT-6.2 Astra (Advanced Reasoning)', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant'    => true,
								'max_tokens'      => 128000
							],
							'gpt-6.2-sol' => [
								'title'           => esc_html__('GPT-6.2 Sol (Coding and Reasoning)', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant'    => true,
								'max_tokens'      => 128000
							],
							'gpt-6-astra' => [
								'title' => esc_html__('GPT-6 Astra (Previous Generation)', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant' => true,
								'max_tokens' => 128000
							],
							'gpt-6.1-sol' => [
								'title'           => esc_html__('GPT-6.1 Sol (Coding and Reasoning)', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant'    => true,
								'max_tokens'      => 128000
							],
							'gpt-6.1-terra' => [
								'title'           => esc_html__('GPT-6.1 Terra (Balanced)', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant'    => true,
								'max_tokens'      => 128000
							],
							'gpt-6-sol' => [
								'title' => esc_html__('GPT-6 Sol (Coding and Agentic)', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant' => true,
								'max_tokens' => 128000
							],
							'gpt-6-luna' => [
								'title' => esc_html__('GPT-6 Luna (Efficient)', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant' => true,
								'max_tokens' => 128000
							],
							'gpt-5.6-sol' => [
								'title' => esc_html__('GPT-5.6 Sol (Flagship)', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant' => true,
								'max_tokens' => 120000
							],
							'gpt-5.6-terra' => [
								'title' => esc_html__('GPT-5.6 Terra (Balanced)', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant' => true,
								'max_tokens' => 120000
							],
							'gpt-5.6-luna' => [
								'title' => esc_html__('GPT-5.6 Luna (Fast and Cheap)', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant' => true,
								'max_tokens' => 120000
							],
							'gpt-5.5-pro' => [
								'title' => esc_html__('GPT-5.5 Pro', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant' => true,
								'max_tokens' => 120000
							],
							'gpt-5.5' => [
								'title' => esc_html__('GPT-5.5', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant' => true,
								'max_tokens' => 120000
							],
							'gpt-5.4-pro' => [
								'title' => esc_html__('GPT-5.4 Pro', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant' => true,
								'max_tokens' => 128000
							],
							'gpt-5.4' => [
								'title' => esc_html__('GPT-5.4', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant' => true,
								'max_tokens' => 128000
							],
							'gpt-5.4-mini' => [
								'title' => esc_html__('GPT-5.4 Mini', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant' => true,
								'max_tokens' => 128000
							]
						]
                    ],
                    'claude' => [
                        'title'         => esc_html__('Anthropic (Claude)', 'calculated-fields-form'),
                        'default_model' => 'claude-sonnet-5-5',
                        'api_key_url'   => 'https://console.anthropic.com/settings/keys',
						'models'        => [
							'claude-fable-5-2' => [
								'title'           => esc_html__('Claude Fable 5.2 (Most Powerful)', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant'    => true,
								'max_tokens'      => 128000
							],
							'claude-opus-5-6' => [
								'title'           => esc_html__('Claude Opus 5.6', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant'    => true,
								'max_tokens'      => 128000
							],
							'claude-opus-5-5' => [
								'title'           => esc_html__('Claude Opus 5.5', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant'    => true,
								'max_tokens'      => 128000
							],
							'claude-sonnet-5-6' => [
								'title'           => esc_html__('Claude Sonnet 5.6', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant'    => true,
								'max_tokens'      => 128000
							],
							'claude-sonnet-5-5' => [
								'title'           => esc_html__('Claude Sonnet 5.5', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant'    => true,
								'max_tokens'      => 128000
							],
							'claude-haiku-5-5' => [
								'title'           => esc_html__('Claude Haiku 5.5 (Fast)', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant'    => true,
								'max_tokens'      => 128000
							],
							'claude-fable-5-1' => [
								'title'           => esc_html__('Claude Fable 5.1 (Legacy)', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant'    => true,
								'max_tokens'      => 128000
							],
							'claude-fable-5' => [
								'title'           => esc_html__('Claude Fable 5 (Legacy)', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant'    => true,
								'max_tokens'      => 128000
							],
							'claude-opus-5' => [
								'title'           => esc_html__('Claude Opus 5 (Legacy)', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant'    => true,
								'max_tokens'      => 128000
							],
							'claude-sonnet-5' => [
								'title'           => esc_html__('Claude Sonnet 5 (Legacy)', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant'    => true,
								'max_tokens'      => 128000
							],
							'claude-opus-4-8' => [
								'title'           => esc_html__('Claude Opus 4.8 (Legacy)', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant'    => true,
								'max_tokens'      => 128000
							],
							'claude-opus-4-7' => [
								'title'           => esc_html__('Claude Opus 4.7 (Legacy)', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant'    => true,
								'max_tokens'      => 128000
							],
							'claude-opus-4-6' => [
								'title'           => esc_html__('Claude Opus 4.6 (Legacy)', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant'    => true,
								'max_tokens'      => 128000
							],
							'claude-sonnet-4-6' => [
								'title'           => esc_html__('Claude Sonnet 4.6 (Legacy)', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant'    => true,
								'max_tokens'      => 128000
							],
							'claude-opus-4-5-20251101' => [
								'title'           => esc_html__('Claude Opus 4.5 (Deprecated)', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant'    => true,
								'max_tokens'      => 64000
							],
							'claude-haiku-4-5-20251001' => [
								'title'           => esc_html__('Claude Haiku 4.5 (Legacy)', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant'    => true,
								'max_tokens'      => 64000
							]
						]
                    ],
					'gemini' => [
						'title'         => esc_html__('Google (Gemini)', 'calculated-fields-form'),
						'default_model' => 'gemini-3.8-flash',
						'api_key_url'   => 'https://aistudio.google.com/app/api-keys',
						'models'        => [
							'gemini-4-carbon' => [
								'title'           => esc_html__('Gemini 4 Carbon (Most Powerful)', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant'    => true,
								'max_tokens'      => 64000
							],
							'gemini-4-neon' => [
								'title'           => esc_html__('Gemini 4 Neon (Fast Advanced Reasoning)', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant'    => true,
								'max_tokens'      => 64000
							],
							'gemini-helium' => [
								'title'           => esc_html__('Gemini Helium (Fast and Efficient)', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant'    => true,
								'max_tokens'      => 64000
							],
							'gemini-4-hydrogen' => [
								'title'           => esc_html__('Gemini 4 Hydrogen (Balanced)', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant'    => true,
								'max_tokens'      => 64000
							],
							'gemini-3.8-flash' => [
								'title'           => esc_html__('Gemini 3.8 Flash (Previous Generation)', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant'    => true,
								'max_tokens'      => 64000
							],
							'gemini-3.6-flash' => [
								'title'           => esc_html__('Gemini 3.6 Flash', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant'    => true,
								'max_tokens'      => 64000
							],
							'gemini-3.5-flash-lite' => [
								'title'           => esc_html__('Gemini 3.5 Flash-Lite (Fast and Efficient)', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant'    => true,
								'max_tokens'      => 64000
							],
							'gemini-3.1-flash-lite' => [
								'title'           => esc_html__('Gemini 3.1 Flash-Lite (Lowest Cost)', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant'    => true,
								'max_tokens'      => 64000
							]
						]
					],
                    'minimax' => [
                        'title'         => esc_html__('MiniMax', 'calculated-fields-form'),
                        'default_model' => 'MiniMax-M3.1-Flash',
                        'api_key_url'   => 'https://platform.minimax.io/user-center/basic-information',
                        'models'        => [
							'MiniMax-M4' => [
								'title'           => esc_html__('MiniMax M4 (Most Capable)', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant'    => true,
								'max_tokens'      => 64000
							],
							'MiniMax-M4-Highspeed' => [
								'title'           => esc_html__('MiniMax M4 Highspeed (Pay-as-you-go)', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant'    => true,
								'max_tokens'      => 64000
							],
							'MiniMax-M3.1-Flash' => [
								'title'           => esc_html__('MiniMax M3.1 Flash (Advanced Coding)', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant'    => true,
								'max_tokens'      => 64000
							],
                            'MiniMax-M3' => [
                                'title'           => esc_html__('MiniMax M3', 'calculated-fields-form'),
                                'form-generation' => true,
                                'ai-assistant'    => true,
                                'max_tokens'      => 64000
                            ],
                            'DeepSeek-Flash' => [
                                'title'           => esc_html__('DeepSeek V4.1 Flash (Hosted by MiniMax)', 'calculated-fields-form'),
                                'form-generation' => true,
                                'ai-assistant'    => true,
                                'max_tokens'      => 64000
                            ]
                        ]
                    ],
                    'kimi' => [
                        'title'         => esc_html__('Kimi (Moonshot AI)', 'calculated-fields-form'),
                        'default_model' => 'kimi-k3.1-pro',
                        'api_key_url'   => 'https://platform.moonshot.ai/console/api-keys',
                        'models'        => [
							'kimi-k3.1-pro' => [
								'title' => esc_html__('Kimi K3.1 Pro (Latest)', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant' => true,
								'max_tokens' => 64000
							],
							'kimi-k3.1-pro-highspeed' => [
								'title' => esc_html__('Kimi K3.1 Pro Highspeed (Fast)', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant' => true,
								'max_tokens' => 64000
							],
                            'kimi-k3' => [
                                'title' => esc_html__('Kimi K3', 'calculated-fields-form'),
                                'form-generation' => true,
                                'ai-assistant' => true,
                                'max_tokens' => 64000
                            ]
                        ]
                    ],
                    'deepseek' => [
                        'title'         => esc_html__('DeepSeek', 'calculated-fields-form'),
                        'default_model' => 'deepseek-flash',
                        'api_key_url'   => 'https://platform.deepseek.com/api_keys',
						'models' => [
							'deepseek-flash' => [
								'title' => esc_html__('DeepSeek V4.1 Flash', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant' => true,
								'max_tokens' => 128000
							],
							'deepseek-v4-pro' => [
								'title' => esc_html__('DeepSeek V4 Pro', 'calculated-fields-form'),
								'form-generation' => true,
								'ai-assistant' => true,
								'max_tokens' => 128000
							]
						]
                    ]
                ];
                self::$default_model = self::$models[self::$default_provider]['default_model'];

                // Check if there are models registered using the WordPress Connector API.
                if ( function_exists('wp_ai_client_prompt') ) {
                    try {
                        $supports_text_generation = wp_ai_client_prompt('test')->is_supported_for_text_generation();
                    } catch (\Throwable $e) {
                        // The CFF providers are already initialized.
                        return;
                    }
                    if ($supports_text_generation) {
                        self::$default_provider = 'wordpress-ai';
                        self::$models['wordpress-ai'] = [
                            'title'         => esc_html__('WordPress AI Connector', 'calculated-fields-form'),
                            'default_model' => '*',
                            'api_key_url'   => admin_url('options-connectors.php'),
                            'models'        => [
                                '*' => [
                                    'form-generation' => true,
                                    'ai-assistant' => true,
                                    'max_tokens' => 64000
                                ]
                            ]
                        ];
                    }
                }
            }
        }

        public static function get_models() {
            self::init_models();
            return self::$models;
        }

        public static function get_provider_from_model($model) {
            self::init_models();
            foreach (self::$models as $provider => $data) {
                if (array_key_exists($model, $data['models'])) {
                    return $provider;
                }
            }
            return null; // Model not found
        }

        public static function get_models_for_provider($provider) {
            self::init_models();
            return isset( self::$models[$provider] ) ? self::$models[$provider]['models'] : [];
        }

        public static function get_default_provider() {
            self::init_models();
            return self::$default_provider;
        }

        public static function get_default_model() {
            self::init_models();
            return self::$default_model;
        }

        private static function get_attribute_from_context( $context, $attribute ) {
            if (! isset(self::$contexts[$context])) {
                return '';
            }
            self::init_models();
            $contexts = unserialize(serialize(self::$contexts));
            $prefix = $contexts[$context];
            $attribute_value = get_option($prefix . '_' . $attribute);
            if ($attribute_value !== false) {
                return $attribute_value;
            }
            unset($contexts[$context]);
            foreach ($contexts as $other_context => $prefix) {
                $attribute_value = get_option($prefix . '_' . $attribute);
                if ($attribute_value !== false) {
                    return $attribute_value;
                }
            }
            return '';
        }

        private static function set_attribute_from_context($context, $attribute, $value)
        {
            if (! isset(self::$contexts[$context])) {
                return;
            }
            update_option(self::$contexts[$context] . '_' . $attribute, $value);
        }

        public static function get_selected_provider_from_context($context) {
            return self::get_attribute_from_context($context, 'provider');
        }

        public static function get_selected_model_from_context($context) {
            $model = self::get_attribute_from_context($context, 'model');
            if ($model === '') {
                return $model;
            }

            $provider = self::get_selected_provider_from_context($context);
            // The WordPress connector selection does not use a model ID from this catalog.
            if ($provider !== 'wordpress-ai' && isset(self::$models[$provider]) && !isset(self::$models[$provider]['models'][$model])) {
                return self::$models[$provider]['default_model'];
            }
            return $model;
        }

        public static function get_selected_api_key_from_context($context) {
            return self::get_attribute_from_context($context, 'api_key');
        }

        public static function set_selected_provider_from_context($context, $value)
        {
            return self::set_attribute_from_context($context, 'provider', $value);
        }

        public static function set_selected_model_from_context($context, $value)
        {
            return self::set_attribute_from_context($context, 'model', $value);
        }

        public static function set_selected_api_key_from_context($context, $value)
        {
            return self::set_attribute_from_context($context, 'api_key', $value);
        }

        // Instance methods.

        /**
         * Convert natural language description to JavaScript formula
         * This runs ONLY in admin when creating/editing the form
         */
        public function request($prompt, $context) {
            // Reset continuation state for new requests.
            if ( ! empty( $this->error_mssgs['invalidProvider'] ) ) {
                return ['error' => $this->error_mssgs['invalidProvider']];
            }
            switch($this->api_provider) {
                case 'openai':
                    return $this->call_openai($prompt, $context);
                case 'gemini':
                    return $this->call_gemini($prompt, $context);
                case 'claude':
                    return $this->call_claude($prompt, $context);
                case 'minimax':
                    return $this->call_minimax($prompt, $context);
                case 'kimi':
                    return $this->call_kimi($prompt, $context);
                case 'deepseek':
                    return $this->call_deepseek($prompt, $context);
                case 'wordpress-ai':
                    return $this->call_wordpress_ai($prompt, $context);
                default:
                    return ['error' => esc_html__('Unknown provider', 'calculated-fields-form')];
            }
        }

        /***************************** PRIVATE METHODS *****************************/

        /**
         * Check if we got substantial output before attempting continuation
         */
        private function has_substantial_output($content) {
            return strlen(trim($content)) >= $this->min_useful_output;
        }

        /**
         * Call WordPress AI connector
         */
        private function call_wordpress_ai($prompt, $context) {
			$_set_timeout = function($timeout){ return 120; };
			add_filter('wp_ai_client_default_request_timeout', $_set_timeout, 999);

			try {
                if ( function_exists('wp_ai_client_prompt') ) {
                    $response = wp_ai_client_prompt($prompt)
                        ->using_system_instruction($context)
                        ->generate_text();
                } else {
                    return ['error' => esc_html__('WordPress AI inference is not available', 'calculated-fields-form')];
                }
			} catch (\Throwable $e) {
                return ['error' => esc_html__('WordPress AI inference is not available', 'calculated-fields-form')];
			} finally {
				remove_filter('wp_ai_client_default_request_timeout', $_set_timeout, 999);
			}

            if (is_wp_error($response)) {
                return ['error' => $response->get_error_message()];
            }

            return [
                'response' => $response
            ];
        }

        /**
         * Call OpenAI API with automatic continuation handling
         */
        private function call_openai($prompt, $context) {
            // Use specified model or default
            $model = $this->model ?: self::$models['openai']['default_model'];

			// Models that require the Responses API.
			$use_responses = in_array(
				$model,
				['gpt-5.4-pro', 'gpt-5.5-pro'],
				true
			);

			$max_output_tokens = 128000;
			$token_budget = max(
				1,
				min((int) $this->max_tokens, $max_output_tokens)
			);

			if ($use_responses) {
				$url = 'https://api.openai.com/v1/responses';

				$data = [
					'model'             => $model,
					'instructions'      => $context,
					'input'             => $prompt,
					'max_output_tokens' => $token_budget,
					'store'             => false,
					'text'              => [
						'format' => ['type' => 'json_object']
					]
				];
			} else {
				$url = 'https://api.openai.com/v1/chat/completions';

				$data = [
					'model' => $model,
					'messages' => [
						[
							'role'    => 'system',
							'content' => $context
						],
						[
							'role'    => 'user',
							'content' => $prompt
						]
					],
					'max_completion_tokens' => $token_budget,
					'response_format' => ['type' => 'json_object']
				];
			}

            // Send request to OpenAI API.
            $response = wp_remote_post($url, [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer ' . $this->api_key
                ],
                'body' => json_encode($data),
                'timeout' => $this->timeout
            ]);

            if (is_wp_error($response)) {
                return ['error' => $response->get_error_message()];
            }

            $body = json_decode(wp_remote_retrieve_body($response), true);

			if (!is_array($body)) {
				return ['error' => esc_html__('Invalid OpenAI response', 'calculated-fields-form')];
			}

			if (isset($body['error']['message'])) {
				return ['error' => $body['error']['message']];
			}

			$response_content = null;
			$refusal = null;
			$token_limit_reached = false;

			if ($use_responses) {
				$status = $body['status'] ?? 'unknown';

				$token_limit_reached = (
					$status === 'incomplete' &&
					($body['incomplete_details']['reason'] ?? '') ===
					'max_output_tokens'
				);

				foreach (($body['output'] ?? []) as $item) {
					if (($item['type'] ?? '') !== 'message') {
						continue;
					}

					foreach (($item['content'] ?? []) as $block) {
						if (($block['type'] ?? '') === 'refusal') {
							$refusal = $block['refusal'] ?? esc_html__('OpenAI refused the request', 'calculated-fields-form');
							break 2;
						}

						if (
							($block['type'] ?? '') === 'output_text' &&
							isset($block['text'])
						) {
							$response_content = $block['text'];
							break 2;
						}
					}
				}

				// Do not return partial responses interrupted for other reasons.
				if (!$token_limit_reached && $status !== 'completed') {
					return [
						'error' => esc_html__('OpenAI response was not completed: ', 'calculated-fields-form') .
							($body['incomplete_details']['reason'] ?? $status)
					];
				}
			} else {
				$message = $body['choices'][0]['message'] ?? [];

				$response_content = $message['content'] ?? null;
				$refusal = $message['refusal'] ?? null;

				$token_limit_reached = (
					($body['choices'][0]['finish_reason'] ?? '') === 'length'
				);
			}

			if ($refusal !== null && $refusal !== '') {
				return ['error' => $refusal];
			}

			if ($token_limit_reached) {
				if ($this->retry_flag && $token_budget < $max_output_tokens) {
					$this->retry_flag = false;
					$this->max_tokens = min(
						$token_budget * 2,
						$max_output_tokens
					);

					return $this->call_openai($prompt, $context);
				}

				return [
					'error' => sprintf(
						$this->error_mssgs['insufficientTokens'],
						$token_budget
					)
				];
			}

			if (is_string($response_content) && $response_content !== '') {
				return ['response' => $response_content];
			}

			return ['error' => esc_html__('Failed OpenAI request', 'calculated-fields-form')];
		}

        /**
         * Call Google Gemini API with automatic continuation handling
         */
        private function call_gemini($prompt, $context) {
            // Use specified model or default
            $model = $this->model ?: self::$models['gemini']['default_model'];
            $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . $model . ':generateContent?key=' . $this->api_key;

            $data = [
                'system_instruction' => [
                    'parts' => [
                        ['text' => $context]
                    ]
                ],
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [
                            ['text' => $prompt]
                        ]
                    ]
                ],
                'generationConfig' => [
                    'maxOutputTokens' => $this->max_tokens,
                ]
            ];

            $response = wp_remote_post($url, [
                'headers' => [
                    'Content-Type' => 'application/json'
                ],
                'body' => json_encode($data),
                'timeout' => $this->timeout
            ]);

            if (is_wp_error($response)) {
                return ['error' => $response->get_error_message()];
            }

            $body = json_decode(wp_remote_retrieve_body($response), true);

            if (isset($body['candidates'][0]['content']['parts'][0]['text'])) {
                $response_content = $body['candidates'][0]['content']['parts'][0]['text'];
                $finish_reason = $body['candidates'][0]['finishReason'] ?? 'UNKNOWN';

                // Check if response was cut off due to token limit (MAX_TOKENS in Gemini)
                if ($finish_reason === 'MAX_TOKENS') {
                    // First, check if we got substantial output
                    if (!$this->has_substantial_output($response_content)) {
						if ($this->retry_flag && $this->max_tokens < 65536) {
                            $this->retry_flag = false;
                            $this->max_tokens = min($this->max_tokens * 2, 65536);
                            return $this->call_gemini($prompt, $context);
                        } else {
                            // Token limit hit but no useful output - likely spent on reasoning/processing
                            return [
                                'error' => sprintf($this->error_mssgs['insufficientTokens'], $this->max_tokens)
                            ];
                        }
                    }
                }

                return ['response' => $response_content];
            }

            if (isset($body['error']['message'])) {
                return ['error' => $body['error']['message']];
            }

            return ['error' => esc_html__('Failed Gemini request', 'calculated-fields-form')];
        }

        /**
         * Call MiniMax API with automatic continuation handling
         */
        private function call_minimax($prompt, $context) {
            $url = 'https://api.minimax.io/v1/chat/completions';

            $model = $this->model ?: self::$models['minimax']['default_model'];
            $messages = [
                [
                    'role' => 'system',
                    'content' => $context
                ],
                [
                    'role' => 'user',
                    'content' => $prompt
                ]
            ];

            $data = [
                'model' => $model,
                'messages' => $messages,
                'max_tokens' => $this->max_tokens
            ];

            $response = wp_remote_post($url, [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer ' . $this->api_key
                ],
                'body' => json_encode($data),
                'timeout' => $this->timeout
            ]);

            if (is_wp_error($response)) {
                return ['error' => $response->get_error_message()];
            }

            $body = json_decode(wp_remote_retrieve_body($response), true);

            if (isset($body['choices'][0]['message']['content'])) {
                $response_content = $body['choices'][0]['message']['content'];
                $finish_reason = $body['choices'][0]['finish_reason'] ?? 'unknown';

                if ($finish_reason === 'length') {
                    if ($this->retry_flag) {
                        $this->retry_flag = false;
                        $this->max_tokens *= 2;
                        return $this->call_minimax($prompt, $context);
                    } else {
                        return [
                            'error' => sprintf($this->error_mssgs['insufficientTokens'], $this->max_tokens)
                        ];
                    }
                }

                return ['response' => $response_content];
            }

            if (isset($body['error']['message'])) {
                return ['error' => $body['error']['message']];
            }

            return ['error' => esc_html__('Failed MiniMax request', 'calculated-fields-form')];
        }

        /**
         * Call Claude (Anthropic) API with automatic continuation handling
         */
        private function call_claude($prompt, $context) {
            $url = 'https://api.anthropic.com/v1/messages';

            // Use specified model or default
            $model = $this->model ?: self::$models['claude']['default_model'];

            $data = [
                'model'      => $model,
                'max_tokens' => $this->max_tokens,
                'system'     => $context,
                'messages'   => [
                    [
                        'role'    => 'user',
                        'content' => $prompt
                    ]
                ]
            ];

            $response = wp_remote_post($url, [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'x-api-key' => $this->api_key,
                    'anthropic-version' => '2023-06-01'
                ],
                'body' => json_encode($data),
                'timeout' => $this->timeout
            ]);

            if (is_wp_error($response)) {
                return ['error' => $response->get_error_message()];
            }

            $body = json_decode(wp_remote_retrieve_body($response), true);

			$response_content = null;

			foreach (($body['content'] ?? []) as $block) {
				if (
					($block['type'] ?? '') === 'text' &&
					isset($block['text'])
				) {
					$response_content = $block['text'];
					break;
				}
			}

			if ($response_content !== null) {
                $stop_reason = $body['stop_reason'] ?? 'unknown';

                // Check if response was cut off due to token limit
                if ($stop_reason === 'max_tokens') {
                    // First, check if we got substantial output
                    if (!$this->has_substantial_output($response_content)) {
                        if ($this->retry_flag) {
                            $this->retry_flag = false;
                            $this->max_tokens *= 2;
                            return $this->call_claude($prompt, $context);
                        } else {
                            // Token limit hit but no useful output - likely spent on reasoning/processing
                            return [
                                'error' => sprintf($this->error_mssgs['insufficientTokens'], $this->max_tokens)
                            ];
                        }
                    }
                }

                return ['response' => $response_content];
            }

            if (isset($body['error']['message'])) {
                return ['error' => $body['error']['message']];
            }

            return ['error' => esc_html__('Failed Claude request', 'calculated-fields-form')];
        }

        /**
         * Call Kimi (Moonshot AI) API with automatic continuation handling
         */
        private function call_kimi($prompt, $context) {
            $url = 'https://api.moonshot.ai/v1/chat/completions';

            $model = $this->model ?: self::$models['kimi']['default_model'];
            $messages = [
                [
                    'role' => 'system',
                    'content' => $context
                ],
                [
                    'role' => 'user',
                    'content' => $prompt
                ]
            ];

            $data = [
                'model' => $model,
                'messages' => $messages,
                'max_completion_tokens' => $this->max_tokens
            ];

            $response = wp_remote_post($url, [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer ' . $this->api_key
                ],
                'body' => json_encode($data),
                'timeout' => $this->timeout
            ]);

            if (is_wp_error($response)) {
                return ['error' => $response->get_error_message()];
            }

            $body = json_decode(wp_remote_retrieve_body($response), true);

            if (isset($body['choices'][0]['message']['content'])) {
                $response_content = $body['choices'][0]['message']['content'];
                $finish_reason = $body['choices'][0]['finish_reason'] ?? 'unknown';

                if ($finish_reason === 'length') {
                    if ($this->retry_flag) {
                        $this->retry_flag = false;
                        $this->max_tokens *= 2;
                        return $this->call_kimi($prompt, $context);
                    } else {
                        return [
                            'error' => sprintf($this->error_mssgs['insufficientTokens'], $this->max_tokens)
                        ];
                    }
                }

                return ['response' => $response_content];
            }

            if (isset($body['error']['message'])) {
                return ['error' => $body['error']['message']];
            }

            return ['error' => esc_html__('Failed Kimi request', 'calculated-fields-form')];
        }

        /**
         * Call DeepSeek API with automatic continuation handling
         */
        private function call_deepseek($prompt, $context) {
            $url = 'https://api.deepseek.com/v1/chat/completions';

            $model = $this->model ?: self::$models['deepseek']['default_model'];
            $messages = [
                [
                    'role'    => 'system',
                    'content' => $context
                ],
                [
                    'role'    => 'user',
                    'content' => $prompt
                ]
            ];

            $data = [
                'model'      => $model,
                'messages'   => $messages,
                'max_tokens' => $this->max_tokens
            ];

            $response = wp_remote_post($url, [
                'headers' => [
                    'Content-Type'  => 'application/json',
                    'Authorization' => 'Bearer ' . $this->api_key
                ],
                'body'    => json_encode($data),
                'timeout' => $this->timeout
            ]);

            if (is_wp_error($response)) {
                return ['error' => $response->get_error_message()];
            }

            $body = json_decode(wp_remote_retrieve_body($response), true);

            if (isset($body['choices'][0]['message']['content'])) {
                $response_content = $body['choices'][0]['message']['content'];
                $finish_reason    = $body['choices'][0]['finish_reason'] ?? 'unknown';

                if ($finish_reason === 'length') {
                    if ($this->retry_flag) {
                        $this->retry_flag = false;
                        $this->max_tokens *= 2;
                        return $this->call_deepseek($prompt, $context);
                    } else {
                        return [
                            'error' => sprintf($this->error_mssgs['insufficientTokens'], $this->max_tokens)
                        ];
                    }
                }

                return ['response' => $response_content];
            }

            if (isset($body['error']['message'])) {
                return ['error' => $body['error']['message']];
            }

            return ['error' => esc_html__('Failed DeepSeek request', 'calculated-fields-form')];
        }
    }
}