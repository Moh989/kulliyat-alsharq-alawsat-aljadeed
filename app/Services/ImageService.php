<?php
/**
 * Middle East University College (meuc.edu.iq)
 * Copyright (c) 2026 — All Rights Reserved.
 * Proprietary and confidential. See the LICENSE file at the project root.
 * Unauthorized copying, modification, or distribution is prohibited.
 */

namespace App\Services;

use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\File;

class ImageService
{
    protected $manager;
    protected $config;

    public function __construct()
    {
        // Create a new ImageManager instance with the GD driver
        $this->manager = new ImageManager(new Driver());
        $this->config = Config::get('image', [
            'compression' => [
                'default' => [
                    'quality' => 80,
                    'max_width' => 1200,
                    'max_height' => null,
                ],
            ],
            'paths' => [
                'uploads' => 'uploads',
            ],
            'webp' => [
                'enabled' => false,
                'quality' => 80,
            ],
        ]);
    }

    /**
     * Compress and save an image
     *
     * @param \Illuminate\Http\UploadedFile $image
     * @param string $path Directory to save the image
     * @param int $quality Compression quality (1-100)
     * @param int|null $width Width to resize to (null for auto)
     * @param int|null $height Height to resize to (null for auto)
     * @return string The path to the saved image
     */
    public function compressAndSave($image, $path = null, $quality = null, $width = null, $height = null)
    {
        // Use config values if parameters are not provided
        $path = $path ?? $this->config['paths']['uploads'];
        $quality = $quality ?? $this->config['compression']['default']['quality'];
        $width = $width ?? $this->config['compression']['default']['max_width'];
        $height = $height ?? $this->config['compression']['default']['max_height'];
        
        // Generate a unique filename
        $filename = time() . '_' . Str::random(10) . '.' . $image->getClientOriginalExtension();
        
        // Create the full path
        $fullPath = $path . '/' . $filename;
        
        // Create the intervention image instance
        $img = $this->manager->read($image);
        
        // Get original dimensions
        $originalWidth = $img->width();
        $originalHeight = $img->height();
        
        // Scale down to max 1200 on largest dimension while maintaining aspect ratio
        if ($originalWidth > 1200 || $originalHeight > 1200) {
            $maxDimension = max($originalWidth, $originalHeight);
            $ratio = 1200 / $maxDimension;
            $newWidth = round($originalWidth * $ratio);
            $newHeight = round($originalHeight * $ratio);
            $img = $img->resize($newWidth, $newHeight);
        }
        
        // Create the target folder if it does not exist yet (e.g. uploads/albums on a fresh copy),
        // otherwise Intervention throws NotWritableException "Directory does not exist".
        File::ensureDirectoryExists(dirname(public_path($fullPath)));

        // Save the compressed image
        $img->save(public_path($fullPath), $quality);
        
        // Generate WebP version if enabled
        if (isset($this->config['webp']['enabled']) && 
            $this->config['webp']['enabled'] && 
            in_array(strtolower($image->getClientOriginalExtension()), ['jpg', 'jpeg', 'png'])) {
            
            $webpFilename = pathinfo($filename, PATHINFO_FILENAME) . '.webp';
            $webpPath = $path . '/' . $webpFilename;
            
            // Save as WebP if the method exists
            if (method_exists($img, 'toWebp')) {
                $img->toWebp($this->config['webp']['quality'])
                    ->save(public_path($webpPath));
            }
        }
        
        return $fullPath;
    }
    
    /**
     * Compress and save an image with thumbnail
     *
     * @param \Illuminate\Http\UploadedFile $image
     * @param string $path Directory to save the image
     * @param int $quality Compression quality (1-100)
     * @param array $sizes Array of sizes to generate (e.g. ['thumb' => [150, 150], 'medium' => [300, null]])
     * @return array The paths to the saved images
     */
    public function compressAndSaveWithThumbnails($image, $path = null, $quality = null, $sizes = [])
    {
        // Use config values if parameters are not provided
        $path = $path ?? $this->config['paths']['uploads'];
        $quality = $quality ?? $this->config['compression']['default']['quality'];
        
        // If no sizes provided, use thumbnail from config
        if (empty($sizes) && isset($this->config['compression']['thumbnail'])) {
            $sizes = [
                'thumbnail' => [
                    $this->config['compression']['thumbnail']['max_width'],
                    $this->config['compression']['thumbnail']['max_height']
                ]
            ];
        }
        
        // Generate a unique filename base
        $filenameBase = time() . '_' . Str::random(10);
        $extension = $image->getClientOriginalExtension();
        
        // Save the original (compressed)
        $originalPath = $this->compressAndSave($image, $path, $quality);
        
        $paths = [
            'original' => $originalPath
        ];
        
        // Generate thumbnails
        foreach ($sizes as $key => $dimensions) {
            $width = $dimensions[0] ?? null;
            $height = $dimensions[1] ?? null;
            
            $thumbFilename = $filenameBase . '_' . $key . '.' . $extension;
            $thumbPath = $path . '/' . $thumbFilename;
            
            // Create the thumbnail with aspect ratio preservation
            $img = $this->manager->read($image);
            
            // Get original dimensions
            $originalWidth = $img->width();
            $originalHeight = $img->height();
            
                // Scale down while maintaining aspect ratio
                if ($originalWidth > $width || $originalHeight > ($height ?? 1200)) {
                    $maxDimension = max($originalWidth, $originalHeight);
                    $targetMax = max($width ?? 1200, $height ?? 1200);
                    $ratio = $targetMax / $maxDimension;
                    $newWidth = round($originalWidth * $ratio);
                    $newHeight = round($originalHeight * $ratio);
                    $img = $img->resize($newWidth, $newHeight);
                }
            
            // Save the thumbnail
            $img->save(public_path($thumbPath), $quality);
            
            $paths[$key] = $thumbPath;
        }
        
        return $paths;
    }
    
    /**
     * Optimize existing images in a directory
     *
     * @param string $directory Directory containing images to optimize
     * @param int $quality Compression quality (1-100)
     * @param callable|null $callback Optional callback function to execute after each image is processed
     * @return int Number of images optimized
     */
    public function optimizeExistingImages($directory = null, $quality = null, $callback = null)
    {
        // Use config values if parameters are not provided
        $directory = $directory ?? $this->config['paths']['uploads'];
        $quality = $quality ?? $this->config['compression']['default']['quality'];
        $profile = $this->getCompressionProfile('default');
        
        $count = 0;
        $files = glob(public_path($directory) . '/*.{jpg,jpeg,png,gif}', GLOB_BRACE);
        
        foreach ($files as $file) {
            try {
                $img = $this->manager->read($file);
                
                // Get original dimensions
                $width = $img->width();
                $height = $img->height();
                
                // Scale down while maintaining aspect ratio
                if ($width > $profile['max_width'] || $height > 1200) {
                    $maxDimension = max($width, $height);
                    $ratio = 1200 / $maxDimension;
                    $newWidth = round($width * $ratio);
                    $newHeight = round($height * $ratio);
                    $img = $img->resize($newWidth, $newHeight);
                }
                
                // Save with compression
                $img->save($file, $quality);
                $count++;
                
                if (is_callable($callback)) {
                    call_user_func($callback, $file);
                }
            } catch (\Exception $e) {
                // Log error but continue processing other images
                Log::error("Error optimizing image {$file}: " . $e->getMessage());
                continue;
            }
        }
        
        return $count;
    }
    
    /**
     * Get a specific compression profile from config
     *
     * @param string $profile The profile name (default, thumbnail, icon, editor)
     * @return array The compression profile settings
     */
    public function getCompressionProfile($profile = 'default')
    {
        return $this->config['compression'][$profile] ?? $this->config['compression']['default'];
    }
}
