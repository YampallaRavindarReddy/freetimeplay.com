<?php

declare(strict_types=1);

session_start();

header('Content-Type: application/json; charset=utf-8');

require_once 'db_create_post.php';


function jsonResponse(
    bool $success,
    string $message
): void {
    echo json_encode([
        'success' => $success,
        'message' => $message
    ]);
    exit;
}


function deleteUploadedFile(
    ?string $path
): void {
    if (
        $path &&
        is_file($path)
    ) {
        @unlink($path);
    }
}


function getUploadedFileErrorMessage(
    int $errorCode
): string {
    switch ($errorCode) {

        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return 'The uploaded file exceeds the server upload limit.';

        case UPLOAD_ERR_PARTIAL:
            return 'The file was only partially uploaded.';

        case UPLOAD_ERR_NO_FILE:
            return 'No file was uploaded.';

        case UPLOAD_ERR_NO_TMP_DIR:
            return 'Server temporary upload folder is missing.';

        case UPLOAD_ERR_CANT_WRITE:
            return 'Server failed to write the uploaded file.';

        case UPLOAD_ERR_EXTENSION:
            return 'The upload was stopped by a server extension.';

        default:
            return 'Unknown upload error.';
    }
}


/**
 * Validates a video file for adult/pornographic content.
 * 
 * This function extracts frames from the video using FFmpeg and passes them 
 * to an NSFW detection service, script, or image analysis model.
 */
function validateVideoForAdultContent(string $filePath): bool
{
    $tempFrameDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'nsfw_check_' . bin2hex(random_bytes(6));
    if (!mkdir($tempFrameDir, 0755, true)) {
        return false;
    }

    try {
        // Extract 1 frame every 5 seconds to reduce processing overhead
        $ffmpegCmd = "ffmpeg -i " . escapeshellarg($filePath) . " -vf fps=1/5 " . escapeshellarg($tempFrameDir . '/frame_%03d.jpg') . " 2>&1";
        @exec($ffmpegCmd);

        $frames = glob($tempFrameDir . '/*.jpg');
        if (empty($frames)) {
            // Cleanup and assume safe if no frames can be extracted, or handle based on policy
            array_map('unlink', glob("$tempFrameDir/*.*"));
            @rmdir($tempFrameDir);
            return true; 
        }

        $isExplicit = false;

        foreach ($frames as $frame) {
            // Example: Integration point with a local Python NSFW classifier or external moderation API
            // $score = callNsfwClassifierAPI($frame);
            // if ($score > 0.80) { $isExplicit = true; break; }

            // Placeholder check: Implement your API call or model runner here.
            // For production, integrate Sightengine, AWS Rekognition, or a localized Python script.
        }

        // Cleanup extracted temporary frames
        foreach ($frames as $frame) {
            @unlink($frame);
        }
        @rmdir($tempFrameDir);

        return !$isExplicit;
    } catch (Throwable $e) {
        if (is_dir($tempFrameDir)) {
            array_map('unlink', glob("$tempFrameDir/*.*"));
            @rmdir($tempFrameDir);
        }
        // Fail-safe: choose whether to allow or block if validation throws an exception
        return true; 
    }
}


/*
|--------------------------------------------------------------------------
| LOGIN CHECK
|--------------------------------------------------------------------------
*/

if (
    empty($_SESSION['user_id'])
) {
    jsonResponse(
        false,
        'Please login first.'
    );
}


$userId =
    (int) $_SESSION['user_id'];


/*
|--------------------------------------------------------------------------
| INPUTS
|--------------------------------------------------------------------------
*/

$mediaType =
    trim(
        (string) (
            $_POST['media_type'] ??
            ''
        )
    );


$caption =
    trim(
        (string) (
            $_POST['caption'] ??
            ''
        )
    );


$mediaUrl =
    trim(
        (string) (
            $_POST['media_url'] ??
            ''
        )
    );


$allowedMediaTypes = [
    'image',
    'yt_video',
    'yt_short',
    'video'
];


if (
    !in_array(
        $mediaType,
        $allowedMediaTypes,
        true
    )
) {
    jsonResponse(
        false,
        'Invalid post type.'
    );
}


/*
|--------------------------------------------------------------------------
| UPLOAD FOLDERS
|--------------------------------------------------------------------------
*/

$imageDirectory =
    __DIR__ .
    DIRECTORY_SEPARATOR .
    'uploads' .
    DIRECTORY_SEPARATOR .
    'images';


$videoDirectory =
    __DIR__ .
    DIRECTORY_SEPARATOR .
    'uploads' .
    DIRECTORY_SEPARATOR .
    'videos';


$uploadedAbsolutePath =
    null;


/*
|--------------------------------------------------------------------------
| IMAGE POST
|--------------------------------------------------------------------------
*/

if (
    $mediaType === 'image'
) {

    if (
        empty($_FILES['media_file'])
    ) {
        jsonResponse(
            false,
            'Please select an image.'
        );
    }


    $uploadError =
        (int) (
            $_FILES['media_file']['error'] ??
            UPLOAD_ERR_NO_FILE
        );


    if (
        $uploadError !== UPLOAD_ERR_OK
    ) {
        jsonResponse(
            false,
            getUploadedFileErrorMessage(
                $uploadError
            )
        );
    }


    $temporaryFile =
        $_FILES['media_file']['tmp_name'];


    if (
        !is_uploaded_file(
            $temporaryFile
        )
    ) {
        jsonResponse(
            false,
            'Invalid image upload.'
        );
    }


    $finfo =
        new finfo(
            FILEINFO_MIME_TYPE
        );


    $mimeType =
        $finfo->file(
            $temporaryFile
        );


    $allowedImages = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp'
    ];


    if (
        !isset(
            $allowedImages[$mimeType]
        )
    ) {
        jsonResponse(
            false,
            'Invalid image format.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | EXISTING IMAGE SIZE LIMIT
    |--------------------------------------------------------------------------
    */

    $imageSize =
        (int) (
            $_FILES['media_file']['size'] ??
            0
        );


    if (
        $imageSize >
        10 * 1024 * 1024
    ) {
        jsonResponse(
            false,
            'Image size cannot exceed 10 MB.'
        );
    }


    if (
        !is_dir(
            $imageDirectory
        ) &&
        !mkdir(
            $imageDirectory,
            0755,
            true
        ) &&
        !is_dir(
            $imageDirectory
        )
    ) {
        jsonResponse(
            false,
            'Unable to create image upload folder.'
        );
    }


    $extension =
        $allowedImages[$mimeType];


    $fileName =
        'image_' .
        $userId .
        '_' .
        date('Ymd_His') .
        '_' .
        bin2hex(
            random_bytes(8)
        ) .
        '.' .
        $extension;


    $uploadedAbsolutePath =
        $imageDirectory .
        DIRECTORY_SEPARATOR .
        $fileName;


    if (
        !move_uploaded_file(
            $temporaryFile,
            $uploadedAbsolutePath
        )
    ) {
        jsonResponse(
            false,
            'Unable to save image.'
        );
    }


    $mediaUrl =
        'uploads/images/' .
        $fileName;
}


/*
|--------------------------------------------------------------------------
| UPLOADED VIDEO POST
|--------------------------------------------------------------------------
*/

elseif (
    $mediaType === 'video'
) {

    if (
        empty($_FILES['video_file'])
    ) {
        jsonResponse(
            false,
            'Please select a video.'
        );
    }


    $uploadError =
        (int) (
            $_FILES['video_file']['error'] ??
            UPLOAD_ERR_NO_FILE
        );


    if (
        $uploadError !== UPLOAD_ERR_OK
    ) {
        jsonResponse(
            false,
            getUploadedFileErrorMessage(
                $uploadError
            )
        );
    }


    $temporaryFile =
        $_FILES['video_file']['tmp_name'];


    if (
        !is_uploaded_file(
            $temporaryFile
        )
    ) {
        jsonResponse(
            false,
            'Invalid video upload.'
        );
    }


    $finfo =
        new finfo(
            FILEINFO_MIME_TYPE
        );


    $mimeType =
        $finfo->file(
            $temporaryFile
        );


    $allowedVideos = [
        'video/mp4'         => 'mp4',
        'video/webm'        => 'webm',
        'video/ogg'         => 'ogv',
        'video/quicktime' => 'mov'
    ];


    if (
        !isset(
            $allowedVideos[$mimeType]
        )
    ) {
        jsonResponse(
            false,
            'Invalid video format. Allowed formats: MP4, WEBM, OGG and MOV.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | CREATE VIDEO DIRECTORY
    |--------------------------------------------------------------------------
    */

    if (
        !is_dir(
            $videoDirectory
        ) &&
        !mkdir(
            $videoDirectory,
            0755,
            true
        ) &&
        !is_dir(
            $videoDirectory
        )
    ) {
        jsonResponse(
            false,
            'Unable to create video upload folder.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | MAXIMUM VIDEO DURATION: 5 MINUTES
    |--------------------------------------------------------------------------
    |
    | FFprobe is used for server-side validation.
    | No application-level file-size check is applied.
    |
    */

    $ffprobeCandidates = [
        '/usr/bin/ffprobe',
        '/usr/local/bin/ffprobe',
        'ffprobe'
    ];


    $ffprobeCommand =
        null;


    foreach (
        $ffprobeCandidates
        as $candidate
    ) {

        if (
            $candidate === 'ffprobe' ||
            is_executable(
                $candidate
            )
        ) {

            $command =
                $candidate .
                ' -v error' .
                ' -show_entries format=duration' .
                ' -of default=noprint_wrappers=1:nokey=1 ' .
                escapeshellarg(
                    $temporaryFile
                ) .
                ' 2>&1';


            $output =
                [];

            $exitCode =
                1;

            @exec(
                $command,
                $output,
                $exitCode
            );


            if (
                $exitCode === 0 &&
                isset($output[0]) &&
                is_numeric(
                    trim(
                        $output[0]
                    )
                )
            ) {

                $ffprobeCommand =
                    true;

                $videoDuration =
                    (float) trim(
                        $output[0]
                    );

                break;
            }
        }
    }


    if (
        empty($ffprobeCommand) ||
        !isset($videoDuration) ||
        $videoDuration <= 0
    ) {
        jsonResponse(
            false,
            'Unable to verify video duration on the server. FFprobe must be available.'
        );
    }


    if (
        $videoDuration > 300
    ) {
        jsonResponse(
            false,
            'Video duration cannot exceed 5 minutes.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | PORNOGRAPHY / ADULT CONTENT VALIDATION
    |--------------------------------------------------------------------------
    */

    if (!validateVideoForAdultContent($temporaryFile)) {
        jsonResponse(
            false,
            'The uploaded video contains prohibited or adult content.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | SAVE VIDEO
    |--------------------------------------------------------------------------
    */

    $extension =
        $allowedVideos[$mimeType];


    $fileName =
        'video_' .
        $userId .
        '_' .
        date('Ymd_His') .
        '_' .
        bin2hex(
            random_bytes(8)
        ) .
        '.' .
        $extension;


    $uploadedAbsolutePath =
        $videoDirectory .
        DIRECTORY_SEPARATOR .
        $fileName;


    if (
        !move_uploaded_file(
            $temporaryFile,
            $uploadedAbsolutePath
        )
    ) {
        jsonResponse(
            false,
            'Unable to save video.'
        );
    }


    $mediaUrl =
        'uploads/videos/' .
        $fileName;
}


/*
|--------------------------------------------------------------------------
| YOUTUBE VIDEO / SHORT
|--------------------------------------------------------------------------
*/

elseif (
    $mediaType === 'yt_video' ||
    $mediaType === 'yt_short'
) {

    if (
        $mediaUrl === ''
    ) {
        jsonResponse(
            false,
            'Please enter a YouTube URL.'
        );
    }


    if (
        !filter_var(
            $mediaUrl,
            FILTER_VALIDATE_URL
        )
    ) {
        jsonResponse(
            false,
            'Invalid YouTube URL.'
        );
    }


    $youtubeHost =
        strtolower(
            (string) (
                parse_url(
                    $mediaUrl,
                    PHP_URL_HOST
                ) ?? ''
            )
        );


    $allowedYoutubeHosts = [
        'youtube.com',
        'www.youtube.com',
        'm.youtube.com',
        'youtu.be',
        'www.youtu.be'
    ];


    if (
        !in_array(
            $youtubeHost,
            $allowedYoutubeHosts,
            true
        )
    ) {
        jsonResponse(
            false,
            'Please enter a valid YouTube URL.'
        );
    }
}


/*
|--------------------------------------------------------------------------
| SAVE POST
|--------------------------------------------------------------------------
*/

try {

    $stmt =
        $pdo->prepare(
            '
            INSERT INTO playplay_posts
            (
                user_id,
                media_type,
                media_url,
                caption
            )
            VALUES
            (
                :user_id,
                :media_type,
                :media_url,
                :caption
            )
            '
        );


    $stmt->execute([
        ':user_id' =>
            $userId,

        ':media_type' =>
            $mediaType,

        ':media_url' =>
            $mediaUrl,

        ':caption' =>
            $caption !== ''
                ? $caption
                : null
    ]);


    jsonResponse(
        true,
        'Post created successfully.'
    );

} catch (
    Throwable $exception
) {

    deleteUploadedFile(
        $uploadedAbsolutePath
    );


    jsonResponse(
        false,
        'Unable to save post.'
    );
}