<?php
class ModelToolImage extends Model {
	public function resize($filename, $width, $height) {
		if (!is_file(DIR_IMAGE . $filename) || substr(str_replace('\\', '/', realpath(DIR_IMAGE . $filename)), 0, strlen(DIR_IMAGE)) != str_replace('\\', '/', DIR_IMAGE)) {
			return;
		}

		$extension = pathinfo($filename, PATHINFO_EXTENSION);

		$image_old = $filename;
		$image_new = 'cache/' . utf8_substr($filename, 0, utf8_strrpos($filename, '.')) . '-' . (int)$width . 'x' . (int)$height . '.' . $extension;

		// webp needs GD webp support to resize; without it the original is served (browsers show webp fine)
		if (utf8_strtolower($extension) == 'webp' && !(function_exists('imagecreatefromwebp') && function_exists('imagewebp'))) {
			$image_new = $image_old;
		}

		if (!is_file(DIR_IMAGE . $image_new) || (filemtime(DIR_IMAGE . $image_old) > filemtime(DIR_IMAGE . $image_new))) {
			list($width_orig, $height_orig, $image_type) = getimagesize(DIR_IMAGE . $image_old);
				 
			if (!in_array($image_type, array(IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_GIF, defined('IMAGETYPE_WEBP') ? IMAGETYPE_WEBP : -1))) { 
				return DIR_IMAGE . $image_old;
			}
						
			$path = '';

			$directories = explode('/', dirname($image_new));

			foreach ($directories as $directory) {
				$path = $path . '/' . $directory;

				if (!is_dir(DIR_IMAGE . $path)) {
					@mkdir(DIR_IMAGE . $path, 0777);
				}
			}

			if ($width_orig != $width || $height_orig != $height) {
				$image = new Image(DIR_IMAGE . $image_old);
				$image->resize($width, $height);
				$image->save(DIR_IMAGE . $image_new);
			} else {
				copy(DIR_IMAGE . $image_old, DIR_IMAGE . $image_new);
			}
		}
		
		// Unreadable/corrupt source: no cache file was written, so serve the placeholder instead of a 404 URL.
		// a broken original whose resize fails leaves the older cache file in place: mark it current, or every view
		// decodes the broken original again (replacing the original makes it newer, so it is redone then)
		if ($image_new != $image_old && is_file(DIR_IMAGE . $image_new) && filemtime(DIR_IMAGE . $image_old) > filemtime(DIR_IMAGE . $image_new)) {
			@touch(DIR_IMAGE . $image_new);
		}

		// The placeholder is also copied to this picture's cache name, so later views find a cache file and do not decode
		// the broken original again (it is redone when the original is replaced, as its date is then newer).
		if (!is_file(DIR_IMAGE . $image_new) && $filename != 'no_image.png') {
			$placeholder = $this->resize('no_image.png', $width, $height);

			@copy(DIR_IMAGE . 'cache/no_image-' . (int)$width . 'x' . (int)$height . '.png', DIR_IMAGE . $image_new);

			if (!is_file(DIR_IMAGE . $image_new)) {
				return $placeholder;
			}
		}

		$image_new = str_replace(' ', '%20', $image_new);  // fix bug when attach image on email (gmail.com). it is automatic changing space " " to +
		
		if ($this->request->server['HTTPS']) {
			return $this->config->get('config_ssl') . 'image/' . $image_new;
		} else {
			return $this->config->get('config_url') . 'image/' . $image_new;
		}
	}
}
