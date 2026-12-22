<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | FactoMind Sales Intelligence AI Microservice
    |--------------------------------------------------------------------------
    | External FastAPI service (e.g. Hugging Face Spaces / Render / local dev)
    | called strictly from the Laravel backend so secrets stay server-side.
    */
    'factomind' => [
        'enabled' => filter_var(env('FACTOMIND_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'base_url' => rtrim((string) env('FACTOMIND_API_URL', ''), '/'),
        'api_key' => env('FACTOMIND_API_KEY'),
        'timeout' => (int) env('FACTOMIND_TIMEOUT', 30),
        'connect_timeout' => (int) env('FACTOMIND_CONNECT_TIMEOUT', 8),
        'default_store_id' => env('FACTOMIND_DEFAULT_STORE_ID', 'BEAUTY_ITALY_MAIN'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Cosmetics AI Visual Quality Inspection (YOLO11 + AnomalyCLIP)
    |--------------------------------------------------------------------------
    | Separate external FastAPI Docker service (e.g. Hugging Face Spaces)
    | due to PyTorch / OpenCV / ViT-L-14 RAM requirements.
    */
    'vision_qc' => [
        'enabled' => filter_var(env('VISION_QC_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'base_url' => rtrim((string) env('VISION_QC_API_URL', ''), '/'),
        'api_key' => env('VISION_QC_API_KEY'),
        'hf_token' => env('VISION_QC_HF_TOKEN'),
        'timeout' => (int) env('VISION_QC_TIMEOUT', 45),
        'connect_timeout' => (int) env('VISION_QC_CONNECT_TIMEOUT', 5),
        'max_upload_kb' => (int) env('VISION_QC_MAX_UPLOAD_KB', 8192),
    ],

    /*
    |--------------------------------------------------------------------------
    | Cosmetics Factory RAG Technical Assistant (Ollama + ChromaDB + Reranker)
    |--------------------------------------------------------------------------
    | Runs locally on a factory PC/server (zero limits/quotas) exposed securely
    | via Cloudflare Tunnel or VPS over HTTPS.
    */
    'rag_assistant' => [
        'enabled' => filter_var(env('RAG_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
        'base_url' => rtrim((string) env('RAG_API_URL', ''), '/'),
        'api_key' => env('RAG_API_KEY'),
        'timeout' => (int) env('RAG_TIMEOUT', 45),
        'connect_timeout' => (int) env('RAG_CONNECT_TIMEOUT', 5),
        'max_upload_kb' => (int) env('RAG_MAX_UPLOAD_KB', 20480),
        'gemini_api_key' => env('GEMINI_API_KEY'),
        'gemini_model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
        'groq_api_key' => env('GROQ_API_KEY'),
        'groq_model' => env('GROQ_MODEL', 'llama-3.3-70b-versatile'),
    ],

];
