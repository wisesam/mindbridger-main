# MindBridger · Open Source AI Library System

오픈 소스 AI 도서관 시스템의 Laravel 메인 저장소입니다. 이 저장소에는 백엔드와 프론트엔드가 포함되어 있습니다.

This is the main Laravel repository for MindBridger. It contains the backend and frontend.

[한국어 설치 안내](#ko) · [이중 언어 오디오](#audio-ko) · [English installation](#en) · [Bilingual audio](#audio-en) · [Demo](https://wise4edu.net/mindbridger)

<a id="ko"></a>

## 환경
  - Apache 웹 서버 2.4.* +
  - MariaDB(MySQL) 10.4.* +
  - PHP 8.0.2 +
  - Laravel 9.52.18

먼저 [웹 및 관리자 프로그램](https://github.com/wisesam/mindbridger.git)을 설치하세요.

## MindBridger 메인 Laravel 프로그램 설치

1. 메인 Laravel 저장소 (백엔드 + 프론트엔드)
   - https://github.com/wisesam/mindbridger-main.git
   - 디렉토리 권한 조정이 필요할 수 있음 (Linux와 MacOS):
     - 예: chown -R apache mindbridger-main, chgrp -R apache mindbridger-main
2. `cp .env.example .env`  (수정 필요)
3. `cp "config/app(default).php" config/app.php` (수정 필요)
4. `cp "config/database(default).php" config/database.php` (수정 필요)
5. `composer install`
6. `php artisan key:generate` (.env 업데이트)
7. DB 마이그레이션 (도서관 관련 테이블 설치)
   - `php artisan migrate`
   - `php artisan db:seed --class=CodeSeeder`
   - (마이그레이션 시 "No such file or directory" 오류가 발생하면, .env의 DB_SOCKET을 업데이트)

8. 심볼릭 링크 생성 (책 표지 이미지용)
  - mindbridger 루트 디렉토리로 이동 (예: c:\xampp\htdocs\mindbridger, /var/www/html/mindbridger)
   - (Windows CMD 예시)  `mklink /D storage "c:\xampp\mindbridger-main\storage\app\public"`
   - (Windows PowerShell 예시) `New-Item -ItemType Junction -Path .\storage -Target "C:\xampp\mindbridger-main\storage\app\public" -Force`
   - (Linux, MacOS 예시) `ln -s /var/www/mindbridger-main/storage/app/public storage`

9. 심볼릭 링크 생성 (CSS, JS, image)
  - mindbridger 루트 디렉토리로 이동 (예: c:\xampp\htdocs\mindbridger, /var/www/html/mindbridger)
  - (Windows CMD 예시)
    - `mklink /D css ..\..\mindbridger-main\public\css`
    - `mklink /D js ..\..\mindbridger-main\public\js`
    - `mklink /D image ..\..\mindbridger-main\public\image`

  - (Windows PowerShell 예시)
    - `New-Item -ItemType Junction -Path "css" -Target "..\..\mindbridger-main\public\css"`
    - `New-Item -ItemType Junction -Path "js" -Target "..\..\mindbridger-main\public\js"`
    - `New-Item -ItemType Junction -Path "image" -Target "..\..\mindbridger-main\public\image"`

  - (Linux, MacOS 예시)
    - `ln -s ../../mindbridger-main/public/css css`
    - `ln -s ../../mindbridger-main/public/js js`
    - `ln -s ../../mindbridger-main/public/image image`

10. http://localhost/mindbridger/vwmldbm 에서 Update 버튼 클릭

<a id="audio-ko"></a>

## 이중 언어 오디오 읽기 (선택 사항)

도서 상세 화면과 독서 이력에서 이중 언어 창을 열면 **▶ Play · Original**과 **▶ Play · 번역 언어** 버튼이 표시됩니다. 두 번째 버튼에는 선택한 언어명이 표시됩니다. 언어를 바꾸면 이전 음성이 멈추고, 각 언어는 마지막으로 읽던 문장의 처음부터 다시 재생됩니다.

### 1. 서버 준비

Windows(XAMPP)와 Linux에서 같은 소스와 설정을 사용합니다. 아래 명령은 `artisan`이 있는 **mindbridger-main** 루트에서 실행하세요. `scripts/book_audio.py`는 이 루트 아래에 둡니다.

- Python 3.10 이상, PHP의 `proc_open`, Symfony Process, OpenAI Realtime API 접속 권한이 필요합니다.
- `book_translations`와 `book_audios` 테이블을 확인하세요. 기존 설치를 업그레이드한다면 `php artisan migrate:status`로 확인한 후 필요한 마이그레이션을 적용하세요.
- PHP 실행 계정에 `storage/app/private/book_audio` 디렉터리를 생성하고 쓸 수 있는 권한이 필요합니다. 이 경로는 공개 심볼릭 링크에 포함하지 마세요.

PHP가 사용할 Python 환경에서 다음을 실행하세요. 이미 호환되는 패키지가 있으면 설치 명령은 생략할 수 있습니다.

```sh
python3 --version
python3 -m pip install "websockets>=16,<18"
python3 -c "from websockets.sync.client import connect"
```

### 2. 환경 설정

서버의 `.env`에 기존 `OPENAI_API_KEY`를 유지하고 아래 설정을 추가하세요. 실제 키를 저장소에 커밋하지 마세요. PHP에서 `python3`을 찾지 못하면 `BOOK_AUDIO_PYTHON`에 해당 Python 실행 파일의 절대 경로를 지정하세요.

```dotenv
BOOK_AUDIO_ENABLED=true
BOOK_AUDIO_PYTHON=python3
BOOK_AUDIO_FFMPEG=ffmpeg
BOOK_AUDIO_DAILY_SEGMENTS=100
```

### 3. 작동 확인

```sh
php artisan config:clear
php artisan view:clear
python3 scripts/book_audio.py --check
```

`audio-ready`가 출력되면 로컬 인코딩이 가능합니다. 이 검사는 OpenAI API를 호출하지 않습니다. 명령줄 검사는 Laravel의 `.env`를 직접 읽지 않으므로, 웹 서버의 실행 환경이 다르면 로컬 진단 화면의 결과도 확인하세요.

| 검사 결과 | 동작 |
| --- | --- |
| `MP3 via …` | FFmpeg로 MP3 저장 (시간당 약 22 MB) |
| `WAV fallback: FFmpeg not found` | Python으로 WAV 저장 (시간당 약 173 MB). 정상 동작입니다. |
| 재생 버튼이 보이지 않음 | 활성화 설정, API 키 유무, PHP의 Python 실행 권한 및 패키지를 확인하고 60초 후 새로고침하세요. |

FFmpeg는 선택 사항입니다. MP3 저장을 원하면 `libmp3lame`을 지원하는 FFmpeg를 설치하세요. 프로젝트에 설치할 경우 Windows는 `tools/ffmpeg/bin/ffmpeg.exe`, Linux는 `tools/ffmpeg/bin/ffmpeg`를 사용합니다.

### 4. 저장 및 비용 확인

로그인 후 짧은 문장을 두 언어로 각각 재생해 보세요. 서버는 생성한 음성을 비공개로 저장하고 같은 기관에서 해당 도서를 읽을 권한이 있는 사용자에게 재사용합니다. 같은 문장과 언어, 모델, 음성으로 다시 재생하면 기존 파일을 사용하고 `book_audios.play_count`가 증가합니다. 기존 WAV 파일도 그대로 재사용합니다.

`BOOK_AUDIO_DAILY_SEGMENTS`는 전체 기관의 하루 신규 생성 시도 횟수를 제한합니다. 금액 한도는 아닙니다. 비로그인 미리보기나 생성 한도 도달 시에는 기기 음성을 사용할 수 있습니다. 오디오를 끄려면 `BOOK_AUDIO_ENABLED=false`로 설정하세요. 이중 언어 텍스트는 계속 읽을 수 있습니다.

## 데모
<a href="https://wise4edu.net/mindbridger" target="_blank">MindBridger 데모</a>

## 서버 사이드 렌더링과 최소 라이브러리
- 오래된 스마트폰에서도 구동할 수 있도록 가볍게 만들기 위해 webpack, vite는 사용하지 않았습니다.

## Laravel 소개
[Laravel](https://laravel.com/)은 MindBridger의 웹 애플리케이션 프레임워크입니다.


<a id="en"></a>

## Environment
  - Apache Web Server 2.4.* +
  - MariaDB(MySQL) 10.4.* +
  - PHP 8.0.2 +
  - Laravel 9.52.18

First, install the [web and administration application](https://github.com/wisesam/mindbridger.git).

## Install the main Laravel application

1. Main Laravel repo (backend + frontend)
   - https://github.com/wisesam/mindbridger-main.git
   - Adjust directory permissions if needed (Linux and MacOS):
     - eg, chown -R apache mindbridger-main, chgrp -R apache mindbridger-main
2. `cp .env.example .env`  (update needed)
3. `cp "config/app(default).php" config/app.php` (update needed)
4. `cp "config/database(default).php" config/database.php` (update needed)
5. `composer install`
6. `php artisan key:generate` (update .env)
7. DB Migration (Library related table installation)
   - `php artisan migrate`
   - `php artisan db:seed --class=CodeSeeder`
   - (If migration gives error like " No such file or directory", then update DB_SOCKET in .env)

8. Create a symbolic link (for cover images)
  - Go to root of mindbridger (eg, c:\xampp\htdocs\mindbridger, /var/www/html/mindbridger)
   - (Windows CMD example)  `mklink /D storage "c:\xampp\mindbridger-main\storage\app\public"`
   - (Window PowerShell example) `New-Item -ItemType SymbolicLink -Path "storage" -Target "C:\xampp\mindbridger-main\storage\app\public"`
   - (Linux, MacOS example) `ln -s /var/www/mindbridger-main/storage/app/public storage`

9. Create symbolic links (CSS, JS, image)
   - Go to root of mindbridger (eg, c:\xampp\htdocs\mindbridger, /var/www/html/mindbridger)
    - (Windows CMD example)
       - `mklink /D css ..\..\mindbridger-main\public\css`
       - `mklink /D js ..\..\mindbridger-main\public\js`
       - `mklink /D image ..\..\mindbridger-main\public\image`

    - (Windows PowerShell example)
       - `New-Item -ItemType SymbolicLink -Path "css" -Target "..\..\mindbridger-main\public\css"`
       - `New-Item -ItemType SymbolicLink -Path "js" -Target "..\..\mindbridger-main\public\js"`
       - `New-Item -ItemType SymbolicLink -Path "image" -Target "..\..\mindbridger-main\public\image"`

    - (Linux, MacOS example)
       - `ln -s ../../mindbridger-main/public/css css`
       - `ln -s ../../mindbridger-main/public/js js`
       - `ln -s ../../mindbridger-main/public/image image`

10. Click Update button from http://localhost/mindbridger/vwmldbm

<a id="audio-en"></a>

## Bilingual audio reading (optional)

Open the bilingual window from the book or reading history page. **▶ Play · Original** reads the source text. The second button reads the selected translation and displays its language name. Switching languages stops the other voice. Each language resumes at the beginning of its last sentence.

### 1. Prepare the server

Windows (XAMPP) and Linux use the same code and configuration. Run the commands below from **mindbridger-main**, the Laravel root containing `artisan`. Keep `scripts/book_audio.py` under this root.

- Provide Python 3.10 or later, PHP `proc_open`, Symfony Process and access to the OpenAI Realtime API.
- Verify that `book_translations` and `book_audios` exist. For upgrades, review `php artisan migrate:status` and apply the required migrations.
- Allow the PHP worker to create and write to `storage/app/private/book_audio`. Keep this directory outside public storage links.

Run these commands in the Python environment used by PHP. Skip the installation command if a compatible package is already present.

```sh
python3 --version
python3 -m pip install "websockets>=16,<18"
python3 -c "from websockets.sync.client import connect"
```

### 2. Configure the environment

Keep the existing `OPENAI_API_KEY` in the server's `.env` and add the following settings. Keep credentials out of source control. If PHP cannot find `python3`, set `BOOK_AUDIO_PYTHON` to the interpreter's absolute path.

```dotenv
BOOK_AUDIO_ENABLED=true
BOOK_AUDIO_PYTHON=python3
BOOK_AUDIO_FFMPEG=ffmpeg
BOOK_AUDIO_DAILY_SEGMENTS=100
```

### 3. Verify the setup

```sh
php artisan config:clear
php artisan view:clear
python3 scripts/book_audio.py --check
```

`audio-ready` confirms local encoding. The check makes no OpenAI request. The command-line script does not load Laravel's `.env` directly. If the web worker has a different environment, check the local diagnostics panel as well.

| Result | Behavior |
| --- | --- |
| `MP3 via …` | FFmpeg saves MP3 audio at about 22 MB per hour. |
| `WAV fallback: FFmpeg not found` | Python saves WAV audio at about 173 MB per hour. Playback still works. |
| Play buttons missing | Check the enable flag, API key presence, PHP process permissions and Python dependencies. Reload after 60 seconds. |

FFmpeg is optional. For MP3 storage, install FFmpeg with `libmp3lame` support. A project-local installation can use `tools/ffmpeg/bin/ffmpeg.exe` on Windows or `tools/ffmpeg/bin/ffmpeg` on Linux.

### 4. Verify storage and cost controls

Sign in and play a short passage in each language. Generated recordings are stored privately and shared with authorized readers of the same book at the same institution. Replaying the same passage with the same language, model and voice reuses the file and increments `book_audios.play_count`. Existing WAV files remain usable after installing FFmpeg.

`BOOK_AUDIO_DAILY_SEGMENTS` limits new generation attempts per day across all institutions. It does not set a spending cap. Guest previews and readers who reach the generation limit can use device voices when available. Set `BOOK_AUDIO_ENABLED=false` to hide both buttons while keeping bilingual text available.

## Demo
<a href="https://wise4edu.net/mindbridger" target="_blank">MindBridger Demo</a>

## Server-side rendering and minimal dependencies
MindBridger uses server-side rendering and avoids webpack and Vite to keep the interface lightweight for older smartphones.

## About Laravel
MindBridger is built with the [Laravel web application framework](https://laravel.com/).
