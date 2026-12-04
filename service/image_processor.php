<?php
/**
 *
 * Marketplace / Classificados Extension for phpBB.
 *
 * @copyright (c) 2026, Mundo phpBB
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace mundophpbb\marketplace\service;

/**
 * Image pipeline for ad photos (GD only, no external dependencies).
 *
 * - optimise(): re-encodes an uploaded photo in place. This drops EXIF/XMP
 *   metadata (GPS position, camera serial...), applies the EXIF orientation so
 *   phone photos are not shown sideways, and caps the longest side.
 * - thumbnail(): builds a small WebP (or JPEG) copy used by listings and cards.
 *
 * Every method fails safe: when GD is missing or an image cannot be decoded the
 * original file is kept untouched and callers fall back to it.
 */
class image_processor
{
	/** Longest side kept for the full-size image. */
	const MAX_SIDE = 1600;

	/** Longest side of listing thumbnails. */
	const THUMB_SIDE = 480;

	/** Refuse to decode images above this many pixels (decompression bombs). */
	const MAX_PIXELS = 40000000;

	/** Sub-folder (inside the upload folder) that holds thumbnails. */
	const THUMB_DIR = 'thumbs/';

	/**
	 * @return bool Whether GD can be used at all
	 */
	public function is_available()
	{
		return function_exists('imagecreatetruecolor') && function_exists('getimagesize');
	}

	/**
	 * Check dimensions before anything is decoded.
	 *
	 * @param string $path
	 * @return bool
	 */
	public function has_safe_dimensions($path)
	{
		$info = @getimagesize($path);
		if (!is_array($info) || empty($info[0]) || empty($info[1]))
		{
			return false;
		}

		return ((int) $info[0] * (int) $info[1]) <= self::MAX_PIXELS;
	}

	/**
	 * Re-encode an uploaded image in place (strip metadata, fix orientation, cap size).
	 *
	 * @param string $path Absolute path of the stored upload
	 * @return bool True when the file was rewritten
	 */
	public function optimise($path)
	{
		if (!$this->is_available() || !is_file($path) || !$this->has_safe_dimensions($path))
		{
			return false;
		}

		$info = @getimagesize($path);
		$type = (int) $info[2];

		// Animated GIFs would lose their animation and GIF carries no EXIF: keep as is.
		if ($type === IMAGETYPE_GIF)
		{
			return false;
		}

		$image = $this->load($path, $type);
		if (!$image)
		{
			return false;
		}

		if ($type === IMAGETYPE_JPEG)
		{
			$image = $this->apply_exif_orientation($image, $path);
		}

		$image = $this->fit($image, self::MAX_SIDE, $type !== IMAGETYPE_JPEG);

		$tmp = $path . '.tmp';
		$saved = $this->save($image, $tmp, $type);
		imagedestroy($image);

		if (!$saved || !is_file($tmp) || filesize($tmp) === 0)
		{
			@unlink($tmp);
			return false;
		}

		if (!@rename($tmp, $path))
		{
			@unlink($tmp);
			return false;
		}

		return true;
	}

	/**
	 * Path of the thumbnail for a stored image (it may not exist yet).
	 *
	 * @param string $upload_path Upload folder, with trailing slash
	 * @param string $filename    Stored image file name
	 * @return string
	 */
	public function thumbnail_path($upload_path, $filename)
	{
		$ext = $this->thumbnail_extension();

		return $upload_path . self::THUMB_DIR . pathinfo($filename, PATHINFO_FILENAME) . '.' . $ext;
	}

	/**
	 * Build (or rebuild) the thumbnail of an image.
	 *
	 * @param string $upload_path Upload folder, with trailing slash
	 * @param string $filename    Stored image file name
	 * @return string Thumbnail path, or '' when it could not be created
	 */
	public function thumbnail($upload_path, $filename)
	{
		$source = $upload_path . $filename;
		if (!$this->is_available() || !is_file($source) || !$this->has_safe_dimensions($source))
		{
			return '';
		}

		$dir = $upload_path . self::THUMB_DIR;
		if (!is_dir($dir))
		{
			@mkdir($dir, 0755, true);
			@file_put_contents($dir . 'index.htm', '');
		}
		if (!is_dir($dir) || !is_writable($dir))
		{
			return '';
		}

		$info = @getimagesize($source);
		$image = $this->load($source, (int) $info[2]);
		if (!$image)
		{
			return '';
		}

		$image = $this->fit($image, self::THUMB_SIDE, true);
		$target = $this->thumbnail_path($upload_path, $filename);
		$type = ($this->thumbnail_extension() === 'webp') ? IMAGETYPE_WEBP : IMAGETYPE_JPEG;

		if ($type === IMAGETYPE_JPEG)
		{
			$image = $this->flatten($image);
		}

		$saved = $this->save($image, $target, $type, true);
		imagedestroy($image);

		return ($saved && is_file($target)) ? $target : '';
	}

	/**
	 * Remove the thumbnail(s) that belong to an image.
	 *
	 * @param string $upload_path
	 * @param string $filename
	 * @return void
	 */
	public function delete_thumbnail($upload_path, $filename)
	{
		$base = $upload_path . self::THUMB_DIR . pathinfo((string) $filename, PATHINFO_FILENAME);
		foreach (['webp', 'jpg'] as $ext)
		{
			if (is_file($base . '.' . $ext))
			{
				@unlink($base . '.' . $ext);
			}
		}
	}

	/**
	 * @return string 'webp' when GD can write WebP, otherwise 'jpg'
	 */
	protected function thumbnail_extension()
	{
		return function_exists('imagewebp') && (imagetypes() & IMG_WEBP) ? 'webp' : 'jpg';
	}

	/**
	 * @return \GdImage|resource|false
	 */
	protected function load($path, $type)
	{
		switch ($type)
		{
			case IMAGETYPE_JPEG:
				return function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($path) : false;
			case IMAGETYPE_PNG:
				return function_exists('imagecreatefrompng') ? @imagecreatefrompng($path) : false;
			case IMAGETYPE_GIF:
				return function_exists('imagecreatefromgif') ? @imagecreatefromgif($path) : false;
			case IMAGETYPE_WEBP:
				return function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false;
		}

		return false;
	}

	protected function save($image, $path, $type, $thumbnail = false)
	{
		switch ($type)
		{
			case IMAGETYPE_JPEG:
				imageinterlace($image, true);
				return @imagejpeg($image, $path, $thumbnail ? 80 : 85);
			case IMAGETYPE_PNG:
				imagesavealpha($image, true);
				return @imagepng($image, $path, 6);
			case IMAGETYPE_WEBP:
				imagesavealpha($image, true);
				return function_exists('imagewebp') ? @imagewebp($image, $path, $thumbnail ? 78 : 82) : false;
			case IMAGETYPE_GIF:
				return @imagegif($image, $path);
		}

		return false;
	}

	/**
	 * Scale down so the longest side is at most $max (never upscales).
	 */
	protected function fit($image, $max, $keep_alpha)
	{
		$width = imagesx($image);
		$height = imagesy($image);
		$longest = max($width, $height);

		if ($longest <= $max)
		{
			// Still copy into a true-colour canvas so palette images re-encode cleanly.
			if (imageistruecolor($image))
			{
				return $image;
			}
			$scale = 1;
		}
		else
		{
			$scale = $max / $longest;
		}

		$new_width = max(1, (int) round($width * $scale));
		$new_height = max(1, (int) round($height * $scale));
		$canvas = imagecreatetruecolor($new_width, $new_height);

		if ($keep_alpha)
		{
			imagealphablending($canvas, false);
			imagesavealpha($canvas, true);
			imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
		}

		imagecopyresampled($canvas, $image, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
		imagedestroy($image);

		return $canvas;
	}

	/**
	 * Put a transparent image on a white background (JPEG has no alpha).
	 */
	protected function flatten($image)
	{
		$width = imagesx($image);
		$height = imagesy($image);
		$canvas = imagecreatetruecolor($width, $height);
		imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
		imagealphablending($canvas, true);
		imagecopy($canvas, $image, 0, 0, 0, 0, $width, $height);
		imagedestroy($image);

		return $canvas;
	}

	/**
	 * Rotate/flip a JPEG according to its EXIF Orientation tag.
	 */
	protected function apply_exif_orientation($image, $path)
	{
		if (!function_exists('exif_read_data'))
		{
			return $image;
		}

		$exif = @exif_read_data($path);
		$orientation = (is_array($exif) && isset($exif['Orientation'])) ? (int) $exif['Orientation'] : 1;

		switch ($orientation)
		{
			case 2:
				imageflip($image, IMG_FLIP_HORIZONTAL);
			break;
			case 3:
				$image = $this->rotate($image, 180);
			break;
			case 4:
				imageflip($image, IMG_FLIP_VERTICAL);
			break;
			case 5:
				$image = $this->rotate($image, -90);
				imageflip($image, IMG_FLIP_HORIZONTAL);
			break;
			case 6:
				$image = $this->rotate($image, -90);
			break;
			case 7:
				$image = $this->rotate($image, 90);
				imageflip($image, IMG_FLIP_HORIZONTAL);
			break;
			case 8:
				$image = $this->rotate($image, 90);
			break;
		}

		return $image;
	}

	protected function rotate($image, $angle)
	{
		$rotated = imagerotate($image, $angle, 0);
		if ($rotated)
		{
			imagedestroy($image);
			return $rotated;
		}

		return $image;
	}
}
