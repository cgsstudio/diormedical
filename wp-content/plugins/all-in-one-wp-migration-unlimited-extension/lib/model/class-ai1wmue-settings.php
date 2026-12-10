<?php
/**
 * Copyright (C) 2014-2025 ServMask Inc.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 *
 * Attribution: This code is part of the All-in-One WP Migration plugin, developed by
 *
 * ███████╗███████╗██████╗ ██╗   ██╗███╗   ███╗ █████╗ ███████╗██╗  ██╗
 * ██╔════╝██╔════╝██╔══██╗██║   ██║████╗ ████║██╔══██╗██╔════╝██║ ██╔╝
 * ███████╗█████╗  ██████╔╝██║   ██║██╔████╔██║███████║███████╗█████╔╝
 * ╚════██║██╔══╝  ██╔══██╗╚██╗ ██╔╝██║╚██╔╝██║██╔══██║╚════██║██╔═██╗
 * ███████║███████╗██║  ██║ ╚████╔╝ ██║ ╚═╝ ██║██║  ██║███████║██║  ██╗
 * ╚══════╝╚══════╝╚═╝  ╚═╝  ╚═══╝  ╚═╝     ╚═╝╚═╝  ╚═╝╚══════╝╚═╝  ╚═╝
 */

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

class Ai1wmue_Settings {

	public function set_backups( $number ) {
		return update_option( 'ai1wmue_backups', $number );
	}

	public function get_backups() {
		return get_option( 'ai1wmue_backups', false );
	}

	public function set_total( $size ) {
		return update_option( 'ai1wmue_total', $size );
	}

	public function get_total() {
		return get_option( 'ai1wmue_total', false );
	}

	public function set_days( $days ) {
		return update_option( 'ai1wmue_days', $days );
	}

	public function get_days() {
		return get_option( 'ai1wmue_days', false );
	}

	public function get_backups_path() {
		return get_option( AI1WM_BACKUPS_PATH_OPTION, AI1WM_DEFAULT_BACKUPS_PATH );
	}

	public function set_backups_path( $path ) {
		$resolved = realpath( $path );

		if ( $resolved === false ) {
			return false;
		}

		if ( $resolved === realpath( ABSPATH ) ) {
			return false;
		}

		return update_option( AI1WM_BACKUPS_PATH_OPTION, $resolved );
	}

	/**
	 * @param  string $path Resolved folder path
	 * @return bool
	 */
	public function is_allowed_backups_path( $path ) {
		if ( ! $this->is_browsable_backups_path( $path ) ) {
			return false;
		}

		$path = $this->normalize_path( $path );

		// The WordPress and content folders themselves would list backups from the whole site
		foreach ( array( ABSPATH, WP_CONTENT_DIR ) as $site_path ) {
			$site_path = realpath( $site_path );
			if ( $site_path !== false && $path === $this->normalize_path( $site_path ) ) {
				return false;
			}
		}

		// A parent of storage would list unfinished export archives as backups
		$storage_path = realpath( AI1WM_STORAGE_PATH );
		if ( $storage_path !== false && strpos( $this->normalize_path( $storage_path ), $path ) === 0 ) {
			return false;
		}

		return true;
	}

	/**
	 * Check whether a folder can be opened in the folder browser,
	 * it can not when the folder and everything inside it are refused as backups folder
	 *
	 * @param  string $path Resolved folder path
	 * @return bool
	 */
	public function is_browsable_backups_path( $path ) {
		$path = $this->normalize_path( $path );

		// Storage files are removed by the storage cleanup, plugin and theme folders are replaced on update,
		// the upgrade folders are emptied by updates, and core folders have files the backups folder protection would overwrite
		$reserved_paths = array(
			AI1WM_STORAGE_PATH,
			ai1wm_get_plugins_dir(),
			WP_CONTENT_DIR . DIRECTORY_SEPARATOR . 'upgrade',
			WP_CONTENT_DIR . DIRECTORY_SEPARATOR . 'upgrade-temp-backup',
			ABSPATH . 'wp-admin',
			ABSPATH . 'wp-includes',
		);
		foreach ( array_merge( $reserved_paths, ai1wm_get_themes_dirs() ) as $reserved_path ) {
			$reserved_path = realpath( $reserved_path );
			if ( $reserved_path !== false && strpos( $path, $this->normalize_path( $reserved_path ) ) === 0 ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Lowercase with a trailing separator, realpath() keeps the typed case on case-insensitive filesystems
	 *
	 * @param  string $path Folder path
	 * @return string
	 */
	protected function normalize_path( $path ) {
		return strtolower( rtrim( $path, DIRECTORY_SEPARATOR ) . DIRECTORY_SEPARATOR );
	}

	public function reset_backups_path() {
		return delete_option( AI1WM_BACKUPS_PATH_OPTION );
	}
}
