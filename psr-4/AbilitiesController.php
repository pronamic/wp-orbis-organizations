<?php
/**
 * Abilities controller
 *
 * @author    Pronamic
 * @copyright 2005-2026 Pronamic
 * @license   GPL-2.0-or-later
 * @package   Pronamic\Orbis\Organizations
 */

declare(strict_types=1);

namespace Pronamic\Orbis\Organizations;

use Pronamic\Orbis\Contacts\ContactJson;
use Pronamic\Orbis\Contacts\PhoneNumbers;
use WP_Comment;
use WP_Error;
use WP_Post;
use WP_User;

/**
 * Abilities controller class
 *
 * @link https://developer.wordpress.org/news/2025/11/introducing-the-wordpress-abilities-api/
 */
final class AbilitiesController {
	/**
	 * Setup.
	 *
	 * @return void
	 */
	public function setup(): void {
		\add_action( 'wp_abilities_api_categories_init', $this->register_ability_categories( ... ) );
		\add_action( 'wp_abilities_api_init', $this->register_abilities( ... ) );

		\add_filter( 'orbis_mcp_server_tools', $this->mcp_server_tools( ... ) );
	}

	/**
	 * Add abilities to the Orbis MCP server tools.
	 *
	 * @link https://github.com/pronamic/orbis-mcp-server
	 * @param string[] $tools Ability names.
	 * @return string[]
	 */
	private function mcp_server_tools( array $tools ): array {
		$tools[] = 'orbis-organizations/search';
		$tools[] = 'orbis-organizations/get';
		$tools[] = 'orbis-organizations/comment';

		return $tools;
	}

	/**
	 * Register ability categories.
	 *
	 * @return void
	 */
	private function register_ability_categories(): void {
		\wp_register_ability_category(
			'orbis-organizations',
			[
				'label'       => \__( 'Orbis Organizations', 'orbis-organizations' ),
				'description' => \__( 'Abilities for working with Orbis organizations.', 'orbis-organizations' ),
			]
		);
	}

	/**
	 * Register abilities.
	 *
	 * @return void
	 */
	private function register_abilities(): void {
		$nullable_integer = [
			'type' => [ 'integer', 'null' ],
		];

		$nullable_string = [
			'type' => [ 'string', 'null' ],
		];

		$link_schema = [
			'type'       => 'object',
			'properties' => [
				'href'  => [ 'type' => 'string' ],
				'title' => [ 'type' => 'string' ],
				'type'  => [
					'type'        => 'string',
					'description' => \__( 'Media type of the link target, for example "text/html".', 'orbis-organizations' ),
				],
			],
		];

		$ai_schema = [
			'type'                 => 'object',
			'required'             => [ 'provider_id', 'model_id' ],
			'properties'           => [
				'provider_id'   => [
					'type'        => 'string',
					'description' => \__( 'ID of the AI provider, for example "anthropic", "openai" or "google".', 'orbis-organizations' ),
					'minLength'   => 1,
				],
				'provider_name' => [
					'type'        => 'string',
					'description' => \__( 'Name of the AI provider, for example "Anthropic", "OpenAI" or "Google".', 'orbis-organizations' ),
				],
				'model_id'      => [
					'type'        => 'string',
					'description' => \__( 'ID of the AI model, for example "claude-opus-4-1", "gpt-5" or "gemini-2.5-pro".', 'orbis-organizations' ),
					'minLength'   => 1,
				],
				'model_name'    => [
					'type'        => 'string',
					'description' => \__( 'Name of the AI model, for example "Claude Opus 4.1", "GPT-5" or "Gemini 2.5 Pro".', 'orbis-organizations' ),
				],
			],
			'additionalProperties' => false,
		];

		$post_id_schema = [
			'type'        => 'integer',
			'description' => \__( 'Post ID of the organization, the post_id in the orbis-organizations/search output.', 'orbis-organizations' ),
			'minimum'     => 1,
		];

		$organization_schema = [
			'type'       => 'object',
			'properties' => [
				'_links'                  => [
					'type'        => 'object',
					'description' => \__( 'HAL links of the organization. Each link has an href and a title that describes what the link is for.', 'orbis-organizations' ),
					'properties'  => [
						'self' => $link_schema,
						'edit' => $link_schema,
					],
				],
				'post_id'                 => [ 'type' => 'integer' ],
				'id'                      => [
					...$nullable_integer,
					'description' => \__( 'ID of the organization in the Orbis organizations table.', 'orbis-organizations' ),
				],
				'contact_id'              => [
					...$nullable_integer,
					'description' => \__( 'ID of the contact in Orbis Contacts.', 'orbis-organizations' ),
				],
				'name'                    => [ 'type' => 'string' ],
				'slug'                    => [ 'type' => 'string' ],
				'content'                 => [
					'type'        => 'string',
					'description' => \__( 'Description of the organization as block editor (Gutenberg) markup. In orbis-organizations/search results this is shortened to a plain text excerpt without markup.', 'orbis-organizations' ),
				],
				'email_addresses'         => [
					'type'        => [ 'array', 'null' ],
					'description' => \__( 'Email addresses of the organization from Orbis Contacts, each with a label.', 'orbis-organizations' ),
					'items'       => [
						'type'       => 'object',
						'properties' => [
							'email' => [ 'type' => 'string' ],
							'label' => [ 'type' => 'string' ],
						],
					],
				],
				'phone_numbers'           => [
					'type'        => [ 'array', 'null' ],
					'description' => \__( 'Phone numbers of the organization from Orbis Contacts, each with the number as entered (input), a label and the number standardized to E.164 (e164, null when it could not be standardized).', 'orbis-organizations' ),
					'items'       => [
						'type'       => 'object',
						'properties' => [
							'input' => [ 'type' => 'string' ],
							'label' => [ 'type' => 'string' ],
							'e164'  => $nullable_string,
						],
					],
				],
				'kvk_number'              => [
					...$nullable_string,
					'description' => \__( 'Chamber of Commerce (KvK) registration number.', 'orbis-organizations' ),
				],
				'vat_number'              => $nullable_string,
				'accounting_email'        => $nullable_string,
				'invoice_email'           => [
					...$nullable_string,
					'description' => \__( 'Email address to send invoices to.', 'orbis-organizations' ),
				],
				'invoice_reference'       => [
					...$nullable_string,
					'description' => \__( 'Reference to mention on invoices.', 'orbis-organizations' ),
				],
				'website'                 => $nullable_string,
				'address'                 => $nullable_string,
				'postcode'                => $nullable_string,
				'city'                    => $nullable_string,
				'country'                 => $nullable_string,
				'iban'                    => $nullable_string,
				'twitter'                 => $nullable_string,
				'facebook'                => $nullable_string,
				'linkedin'                => $nullable_string,
				'payment_method'          => $nullable_string,
				'invoice_shipping_method' => $nullable_string,
				'archived'                => [
					'type'        => 'boolean',
					'description' => \__( 'Whether the organization is archived.', 'orbis-organizations' ),
				],
				'persons'                 => [
					'type'        => 'array',
					'description' => \__( 'Persons connected to the organization, with the note of the connection. These persons do not necessarily work at the organization. Not included in orbis-organizations/search results.', 'orbis-organizations' ),
					'items'       => [
						'type'       => 'object',
						'properties' => [
							'post_id'      => [ 'type' => 'integer' ],
							'display_name' => [ 'type' => 'string' ],
							'note'         => [ 'type' => 'string' ],
							'_links'       => [
								'type'       => 'object',
								'properties' => [
									'self' => $link_schema,
								],
							],
						],
					],
				],
				'users'                   => [
					'type'        => 'array',
					'description' => \__( 'WordPress users connected to the organization. Not included in orbis-organizations/search results.', 'orbis-organizations' ),
					'items'       => [
						'type'       => 'object',
						'properties' => [
							'id'           => [ 'type' => 'integer' ],
							'display_name' => [ 'type' => 'string' ],
						],
					],
				],
				'created'                 => [ 'type' => 'string' ],
				'modified'                => [ 'type' => 'string' ],
				'comment_count'           => [ 'type' => 'integer' ],
			],
		];

		$comment_schema = [
			'type'       => 'object',
			'properties' => [
				'id'       => [ 'type' => 'integer' ],
				'date'     => [ 'type' => 'string' ],
				'author'   => [ 'type' => 'string' ],
				'content'  => [ 'type' => 'string' ],
				'approved' => [ 'type' => 'boolean' ],
				'_links'   => [
					'type'       => 'object',
					'properties' => [
						'self'         => $link_schema,
						'organization' => $link_schema,
					],
				],
			],
		];

		\wp_register_ability(
			'orbis-organizations/search',
			[
				'label'               => \__( 'Search organizations', 'orbis-organizations' ),
				'description'         => \__( 'Searches Orbis organizations (customers, suppliers and other companies or institutions) and returns their contact, address and invoice details. Without a search term all organizations are returned, ordered by name. Use orbis-organizations/get for the full description and the connected persons of an organization, and orbis/search-comments for the comments of an organization.', 'orbis-organizations' ),
				'category'            => 'orbis-organizations',
				'input_schema'        => [
					'type'                 => 'object',
					'default'              => [],
					'properties'           => [
						'search'   => [
							'type'        => 'string',
							'description' => \__( 'Search term, matched against the name, the slug, the email addresses, the phone numbers, the registration number, the VAT number, the website, the city and the accounting and invoice email addresses.', 'orbis-organizations' ),
						],
						'orderby'  => [
							'type'        => 'string',
							'description' => \__( 'Sort the organizations by name, creation date or modification date.', 'orbis-organizations' ),
							'enum'        => [ 'name', 'created', 'modified' ],
							'default'     => 'name',
						],
						'order'    => [
							'type'        => 'string',
							'description' => \__( 'Sort order. Defaults to ascending for the name and descending for the dates.', 'orbis-organizations' ),
							'enum'        => [ 'asc', 'desc' ],
						],
						'per_page' => [
							'type'        => 'integer',
							'description' => \__( 'Maximum number of organizations to return.', 'orbis-organizations' ),
							'minimum'     => 1,
							'maximum'     => 100,
							'default'     => 50,
						],
						'page'     => [
							'type'        => 'integer',
							'description' => \__( 'Page of results to return.', 'orbis-organizations' ),
							'minimum'     => 1,
							'default'     => 1,
						],
					],
					'additionalProperties' => false,
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'total'         => [ 'type' => 'integer' ],
						'page'          => [ 'type' => 'integer' ],
						'per_page'      => [ 'type' => 'integer' ],
						'organizations' => [
							'type'  => 'array',
							'items' => $organization_schema,
						],
					],
				],
				'execute_callback'    => $this->search_organizations( ... ),
				'permission_callback' => fn () => \current_user_can( 'edit_posts' ),
				'meta'                => [
					'show_in_rest' => true,
					'annotations'  => [
						'readonly'    => true,
						'destructive' => false,
						'idempotent'  => true,
					],
				],
			]
		);

		\wp_register_ability(
			'orbis-organizations/get',
			[
				'label'               => \__( 'Get organization', 'orbis-organizations' ),
				'description'         => \__( 'Returns a single Orbis organization with the full description, the connected persons and the connected users. Pass exactly one of post_id, slug or url: a link to an Orbis organization page that the user pastes can be passed as url.', 'orbis-organizations' ),
				'category'            => 'orbis-organizations',
				'input_schema'        => [
					'type'                 => 'object',
					'properties'           => [
						'post_id' => $post_id_schema,
						'slug'    => [
							'type'        => 'string',
							'description' => \__( 'Slug of the organization, for example "stichting-wender".', 'orbis-organizations' ),
							'minLength'   => 1,
						],
						'url'     => [
							'type'        => 'string',
							'description' => \__( 'URL of the Orbis page of the organization, for example a link the user pasted.', 'orbis-organizations' ),
							'minLength'   => 1,
						],
					],
					'additionalProperties' => false,
				],
				'output_schema'       => $organization_schema,
				'execute_callback'    => $this->get_organization( ... ),
				'permission_callback' => fn () => \current_user_can( 'edit_posts' ),
				'meta'                => [
					'show_in_rest' => true,
					'annotations'  => [
						'readonly'    => true,
						'destructive' => false,
						'idempotent'  => true,
					],
				],
			]
		);

		\wp_register_ability(
			'orbis-organizations/comment',
			[
				'label'               => \__( 'Comment on organization', 'orbis-organizations' ),
				'description'         => \__( 'Adds a comment from the current user to an Orbis organization, for example a summary of an email or a note about a conversation. AI assistants must always pass their AI provider and model in the ai input. Use orbis-organizations/search or orbis-organizations/get to find the post ID of the organization and orbis/search-comments for the existing comments of an organization. To attach a file to the organization, use orbis/upload-media or orbis/create-upload-link with the post ID of the organization.', 'orbis-organizations' ),
				'category'            => 'orbis-organizations',
				'input_schema'        => [
					'type'                 => 'object',
					'required'             => [ 'post_id', 'content', 'ai' ],
					'properties'           => [
						'post_id' => $post_id_schema,
						'content' => [
							'type'        => 'string',
							'description' => \__( 'Text of the comment.', 'orbis-organizations' ),
							'minLength'   => 1,
						],
						'ai'      => [
							...$ai_schema,
							'description' => \__( 'The AI provider and model that wrote this comment. AI assistants must always provide this, with the exact provider and model they run on, so that it is clear which comments were written by which AI model.', 'orbis-organizations' ),
						],
					],
					'additionalProperties' => false,
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'comment'      => $comment_schema,
						'organization' => $organization_schema,
					],
				],
				'execute_callback'    => $this->comment_on_organization( ... ),
				'permission_callback' => fn () => \current_user_can( 'edit_posts' ),
				'meta'                => [
					'show_in_rest' => true,
					'annotations'  => [
						'readonly'    => false,
						'destructive' => false,
						'idempotent'  => false,
					],
				],
			]
		);
	}

	/**
	 * Search organizations.
	 *
	 * @param mixed $input Input.
	 * @return array<string, mixed>
	 */
	private function search_organizations( mixed $input = [] ): array {
		global $wpdb;

		/**
		 * WordPress database abstraction object.
		 *
		 * @var \wpdb $wpdb
		 */

		$input = \is_array( $input ) ? $input : [];

		$conditions = [
			"post.post_type = 'orbis_organization'",
			"post.post_status = 'publish'",
		];

		$search = \is_string( $input['search'] ?? null ) ? \trim( $input['search'] ) : '';

		if ( '' !== $search ) {
			$like = '%' . $wpdb->esc_like( $search ) . '%';

			/*
			 * Phone numbers are stored in E.164, so a search term like
			 * `058 1234567` is standardized to find `+31581234567`.
			 */
			$e164 = \class_exists( PhoneNumbers::class ) ? PhoneNumbers::to_e164( $search ) : null;

			$conditions[] = (string) $wpdb->prepare(
				<<<'SQL'
					(
						post.post_title LIKE %s
							OR
						post.post_name LIKE %s
							OR
						post.ID IN (
							SELECT
								post_id
							FROM
								%i
							WHERE
								(
									meta_key IN ( '_orbis_contact_email', '_orbis_contact_phone', '_orbis_kvk_number', '_orbis_vat_number', '_orbis_website', '_orbis_city', '_orbis_accounting_email', '_orbis_invoice_email' )
										AND
									meta_value LIKE %s
								)
									OR
								(
									meta_key = '_orbis_contact_phone'
										AND
									meta_value = %s
								)
						)
					)
					SQL,
				$like,
				$like,
				$wpdb->postmeta,
				$like,
				$e164 ?? ''
			);
		}

		$orderby = \is_string( $input['orderby'] ?? null ) ? $input['orderby'] : 'name';

		$order = \is_string( $input['order'] ?? null ) ? $input['order'] : ( 'name' === $orderby ? 'asc' : 'desc' );

		$order = 'asc' === $order ? 'ASC' : 'DESC';

		$order_sql = match ( $orderby ) {
			'created'  => "post.post_date $order, post.ID $order",
			'modified' => "post.post_modified $order, post.ID $order",
			default    => "post.post_title $order, post.ID $order",
		};

		$per_page = \is_int( $input['per_page'] ?? null ) ? \max( 1, \min( 100, $input['per_page'] ) ) : 50;
		$page     = \is_int( $input['page'] ?? null ) ? \max( 1, $input['page'] ) : 1;
		$offset   = ( $page - 1 ) * $per_page;

		$where = \implode( ' AND ', $conditions );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- The conditions and order are prepared above, the limit and offset are integers.
		$total = (int) $wpdb->get_var( "SELECT COUNT( post.ID ) FROM $wpdb->posts AS post WHERE $where;" );

		$post_ids = \array_map( \intval( ... ), $wpdb->get_col( "SELECT post.ID FROM $wpdb->posts AS post WHERE $where ORDER BY $order_sql LIMIT $per_page OFFSET $offset;" ) );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		\_prime_post_caches( $post_ids );

		$organizations = [];

		foreach ( $post_ids as $post_id ) {
			$post = \get_post( $post_id );

			if ( $post instanceof WP_Post ) {
				$organizations[] = $this->format_organization( $post, true );
			}
		}

		return [
			'total'         => $total,
			'page'          => $page,
			'per_page'      => $per_page,
			'organizations' => $organizations,
		];
	}

	/**
	 * Get organization.
	 *
	 * @param mixed $input Input.
	 * @return array<string, mixed>|WP_Error
	 */
	private function get_organization( mixed $input = [] ): array|WP_Error {
		$input = \is_array( $input ) ? $input : [];

		$post_id = \is_int( $input['post_id'] ?? null ) ? $input['post_id'] : null;
		$slug    = \is_string( $input['slug'] ?? null ) ? \trim( $input['slug'] ) : '';
		$url     = \is_string( $input['url'] ?? null ) ? \trim( $input['url'] ) : '';

		$identifiers = \array_filter( [ (string) $post_id, $slug, $url ] );

		if ( 1 !== \count( $identifiers ) ) {
			return new WP_Error(
				'orbis_organizations_invalid_identifier',
				\__( 'Pass exactly one of post_id, slug or url.', 'orbis-organizations' ),
				[ 'status' => 400 ]
			);
		}

		$lookup = ( null === $post_id );

		if ( $lookup ) {
			$post_id = ( '' === $slug ) ? $this->get_post_id_by_url( $url ) : $this->get_post_id_by_slug( $slug );
		}

		$post = $this->get_readable_organization( $post_id );

		if ( $post instanceof WP_Error && $lookup ) {
			return new WP_Error(
				'orbis_organizations_organization_not_found',
				/* translators: %s: slug or URL */
				\sprintf( \__( 'Organization %s not found.', 'orbis-organizations' ), \implode( '', $identifiers ) ),
				[ 'status' => 404 ]
			);
		}

		if ( $post instanceof WP_Error ) {
			return $post;
		}

		return $this->format_organization( $post, false );
	}

	/**
	 * Comment on organization.
	 *
	 * @param mixed $input Input.
	 * @return array<string, mixed>|WP_Error
	 */
	private function comment_on_organization( mixed $input = [] ): array|WP_Error {
		$input = \is_array( $input ) ? $input : [];

		$comment_meta = $this->get_ability_meta( 'orbis-organizations/comment', $input );

		if ( $comment_meta instanceof WP_Error ) {
			return $comment_meta;
		}

		$post_id = \is_int( $input['post_id'] ?? null ) ? $input['post_id'] : 0;

		$post = $this->get_readable_organization( $post_id );

		if ( $post instanceof WP_Error ) {
			return $post;
		}

		if ( ! \comments_open( $post ) ) {
			return new WP_Error( 'orbis_organizations_comments_closed', \__( 'Comments are closed for this organization.', 'orbis-organizations' ), [ 'status' => 400 ] );
		}

		$content = \is_string( $input['content'] ?? null ) ? \trim( $input['content'] ) : '';

		if ( '' === $content ) {
			return new WP_Error( 'orbis_organizations_missing_content', \__( 'The comment text is required.', 'orbis-organizations' ), [ 'status' => 400 ] );
		}

		$user = \wp_get_current_user();

		/**
		 * Use `wp_new_comment()` instead of `wp_insert_comment()`, so that
		 * comments added via this ability are handled like comments from
		 * the comment form, including filters and notifications.
		 */
		$comment_id = \wp_new_comment(
			\wp_slash(
				[
					'comment_post_ID'      => $post->ID,
					'comment_content'      => $content,
					'comment_type'         => 'comment',
					'comment_parent'       => 0,
					'user_id'              => $user->ID,
					'comment_author'       => $user->display_name,
					'comment_author_email' => $user->user_email,
					'comment_author_url'   => $user->user_url,
					'comment_meta'         => $comment_meta,
				]
			),
			true
		);

		if ( $comment_id instanceof WP_Error ) {
			return $comment_id;
		}

		$comment = false === $comment_id ? null : \get_comment( $comment_id );

		if ( ! $comment instanceof WP_Comment ) {
			return new WP_Error( 'orbis_organizations_comment_failed', \__( 'The comment could not be added.', 'orbis-organizations' ) );
		}

		\clean_post_cache( $post->ID );

		$post = \get_post( $post->ID );

		return [
			'comment'      => $this->format_comment( $comment ),
			'organization' => $post instanceof WP_Post ? $this->format_organization( $post, false ) : null,
		];
	}

	/**
	 * Get the post ID of an organization by slug.
	 *
	 * @param string $slug Slug.
	 * @return int
	 */
	private function get_post_id_by_slug( string $slug ): int {
		$post = \get_page_by_path( \sanitize_title( $slug ), OBJECT, 'orbis_organization' );

		return $post instanceof WP_Post ? $post->ID : 0;
	}

	/**
	 * Get the post ID of an organization by URL.
	 *
	 * When WordPress cannot resolve the URL, for example because the
	 * URL uses another host, the last segment of the path is used as slug.
	 *
	 * @param string $url URL.
	 * @return int
	 */
	private function get_post_id_by_url( string $url ): int {
		// phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.url_to_postid_url_to_postid -- Not a VIP site.
		$post_id = \url_to_postid( $url );

		if ( $post_id > 0 && 'orbis_organization' === \get_post_type( $post_id ) ) {
			return $post_id;
		}

		$path = \wp_parse_url( $url, PHP_URL_PATH );

		if ( ! \is_string( $path ) ) {
			return 0;
		}

		$segments = \array_filter( \explode( '/', $path ), fn ( string $segment ) => '' !== $segment );

		$slug = \end( $segments );

		return false === $slug ? 0 : $this->get_post_id_by_slug( \urldecode( $slug ) );
	}

	/**
	 * Get the organization that the current user can read.
	 *
	 * @param int $post_id Post ID.
	 * @return WP_Post|WP_Error
	 */
	private function get_readable_organization( int $post_id ): WP_Post|WP_Error {
		$post = $post_id > 0 ? \get_post( $post_id ) : null;

		$readable = $post instanceof WP_Post
			&& 'orbis_organization' === $post->post_type
			&& 'trash' !== $post->post_status
			&& \current_user_can( 'read_post', $post->ID );

		if ( ! $readable ) {
			return new WP_Error(
				'orbis_organizations_organization_not_found',
				/* translators: %d: post ID */
				\sprintf( \__( 'Organization with post ID %d not found.', 'orbis-organizations' ), $post_id ),
				[ 'status' => 404 ]
			);
		}

		return $post;
	}

	/**
	 * Get ability meta, with the ability name and the AI provider and model from the input.
	 *
	 * The AI provider and model are required.
	 *
	 * @param string       $ability_name Ability name.
	 * @param array<mixed> $input        Input.
	 * @return array<string, string>|WP_Error
	 */
	private function get_ability_meta( string $ability_name, array $input ): array|WP_Error {
		$meta = [
			'_orbis_organization_ability_name' => $ability_name,
		];

		$ai = \is_array( $input['ai'] ?? null ) ? $input['ai'] : [];

		$ai_meta_keys = [
			'provider_id'   => '_orbis_organization_ai_provider_id',
			'provider_name' => '_orbis_organization_ai_provider_name',
			'model_id'      => '_orbis_organization_ai_model_id',
			'model_name'    => '_orbis_organization_ai_model_name',
		];

		foreach ( $ai_meta_keys as $key => $meta_key ) {
			$value = \is_string( $ai[ $key ] ?? null ) ? \sanitize_text_field( $ai[ $key ] ) : '';

			if ( '' !== $value ) {
				$meta[ $meta_key ] = $value;
			}
		}

		if ( ! \array_key_exists( '_orbis_organization_ai_provider_id', $meta ) || ! \array_key_exists( '_orbis_organization_ai_model_id', $meta ) ) {
			return new WP_Error(
				'orbis_organizations_missing_ai',
				\__( 'The AI provider and model are required: pass the provider_id and model_id of the exact AI provider and model you run on in the ai input.', 'orbis-organizations' ),
				[ 'status' => 400 ]
			);
		}

		return $meta;
	}

	/**
	 * Get a post meta value, null when empty.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $key     Meta key.
	 * @return string|null
	 */
	private function get_meta( int $post_id, string $key ): ?string {
		$value = \get_post_meta( $post_id, $key, true );

		return \is_string( $value ) && '' !== $value ? $value : null;
	}

	/**
	 * Get the name of the first term of a taxonomy, null when there is none.
	 *
	 * @param int    $post_id  Post ID.
	 * @param string $taxonomy Taxonomy.
	 * @return string|null
	 */
	private function get_term_name( int $post_id, string $taxonomy ): ?string {
		if ( ! \taxonomy_exists( $taxonomy ) ) {
			return null;
		}

		$terms = \get_the_terms( $post_id, $taxonomy );

		$term = \is_array( $terms ) ? \reset( $terms ) : false;

		return $term instanceof \WP_Term ? $term->name : null;
	}

	/**
	 * Get the ID of the organization in the Orbis organizations table and the contact ID.
	 *
	 * @param int $post_id Post ID.
	 * @return array{id: int|null, contact_id: int|null}
	 */
	private function get_table_ids( int $post_id ): array {
		global $wpdb;

		/**
		 * WordPress database abstraction object.
		 *
		 * @var \wpdb $wpdb
		 */

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT id, contact_id FROM %i WHERE post_id = %d;',
				$wpdb->prefix . 'orbis_organizations',
				$post_id
			)
		);

		return [
			'id'         => \is_object( $row ) && \is_numeric( $row->id ?? null ) ? (int) $row->id : null,
			'contact_id' => \is_object( $row ) && \is_numeric( $row->contact_id ?? null ) ? (int) $row->contact_id : null,
		];
	}

	/**
	 * Format organization for ability output.
	 *
	 * @param WP_Post $post    Post.
	 * @param bool    $excerpt Whether to shorten the description to an excerpt and leave out the connections.
	 * @return array<string, mixed>
	 */
	private function format_organization( WP_Post $post, bool $excerpt ): array {
		$post_id = $post->ID;

		$links = [
			'self' => [
				'href'  => \get_permalink( $post ),
				'title' => \__( 'Orbis page of this organization. Show this link to the user so they can open the organization directly.', 'orbis-organizations' ),
				'type'  => 'text/html',
			],
		];

		$edit_link = \get_edit_post_link( $post_id, 'raw' );

		if ( \is_string( $edit_link ) ) {
			$links['edit'] = [
				'href'  => $edit_link,
				'title' => \__( 'WordPress admin page to edit this organization.', 'orbis-organizations' ),
				'type'  => 'text/html',
			];
		}

		$ids = $this->get_table_ids( $post_id );

		$data = [
			'_links'                  => $links,
			'post_id'                 => $post_id,
			'id'                      => $ids['id'],
			'contact_id'              => $ids['contact_id'],
			'name'                    => $post->post_title,
			'slug'                    => $post->post_name,
			'content'                 => $excerpt ? \wp_html_excerpt( \wp_strip_all_tags( $post->post_content ), 500, '…' ) : $post->post_content,
			'email_addresses'         => null,
			'phone_numbers'           => null,
			'kvk_number'              => $this->get_meta( $post_id, '_orbis_kvk_number' ),
			'vat_number'              => $this->get_meta( $post_id, '_orbis_vat_number' ),
			'accounting_email'        => $this->get_meta( $post_id, '_orbis_accounting_email' ),
			'invoice_email'           => $this->get_meta( $post_id, '_orbis_invoice_email' ),
			'invoice_reference'       => $this->get_meta( $post_id, '_orbis_invoice_reference' ),
			'website'                 => $this->get_meta( $post_id, '_orbis_website' ),
			'address'                 => $this->get_meta( $post_id, '_orbis_address' ),
			'postcode'                => $this->get_meta( $post_id, '_orbis_postcode' ),
			'city'                    => $this->get_meta( $post_id, '_orbis_city' ),
			'country'                 => $this->get_meta( $post_id, '_orbis_country' ),
			'iban'                    => $this->get_meta( $post_id, '_orbis_iban' ),
			'twitter'                 => $this->get_meta( $post_id, '_orbis_twitter' ),
			'facebook'                => $this->get_meta( $post_id, '_orbis_facebook' ),
			'linkedin'                => $this->get_meta( $post_id, '_orbis_linkedin' ),
			'payment_method'          => $this->get_term_name( $post_id, 'orbis_payment_method' ),
			'invoice_shipping_method' => $this->get_term_name( $post_id, 'orbis_invoice_shipping_method' ),
			'archived'                => null !== $this->get_meta( $post_id, '_orbis_archived_at' ),
		];

		if ( \class_exists( ContactJson::class ) ) {
			$data['email_addresses'] = $this->get_email_addresses( ContactJson::get_email_addresses( $post_id ) );
			$data['phone_numbers']   = $this->get_phone_numbers( ContactJson::get_phone_numbers( $post_id ) );
		}

		if ( ! $excerpt ) {
			$data['persons'] = $this->get_connected_persons( $post_id );
			$data['users']   = $this->get_connected_users( $post_id );
		}

		$data['created']       = $post->post_date;
		$data['modified']      = $post->post_modified;
		$data['comment_count'] = (int) $post->comment_count;

		return $data;
	}

	/**
	 * Get the email addresses from the Orbis Contacts data.
	 *
	 * @param mixed $items Email addresses from `ContactJson::get_email_addresses()`.
	 * @return array<array{email: string, label: string}>
	 */
	private function get_email_addresses( mixed $items ): array {
		$email_addresses = [];

		foreach ( \is_array( $items ) ? $items : [] as $item ) {
			if ( ! \is_array( $item ) || ! \is_string( $item['email'] ?? null ) ) {
				continue;
			}

			$email_addresses[] = [
				'email' => $item['email'],
				'label' => \is_string( $item['label'] ?? null ) ? $item['label'] : '',
			];
		}

		return $email_addresses;
	}

	/**
	 * Get the phone numbers from the Orbis Contacts data.
	 *
	 * @param mixed $items Phone numbers from `ContactJson::get_phone_numbers()`.
	 * @return array<array{input: string, label: string, e164: string|null}>
	 */
	private function get_phone_numbers( mixed $items ): array {
		$phone_numbers = [];

		foreach ( \is_array( $items ) ? $items : [] as $item ) {
			if ( ! \is_array( $item ) || ! \is_string( $item['input'] ?? null ) ) {
				continue;
			}

			$phone_numbers[] = [
				'input' => $item['input'],
				'label' => \is_string( $item['label'] ?? null ) ? $item['label'] : '',
				'e164'  => \is_string( $item['e164'] ?? null ) ? $item['e164'] : null,
			];
		}

		return $phone_numbers;
	}

	/**
	 * Get the Posts 2 Posts connections to an organization.
	 *
	 * @param string $p2p_type Connection type.
	 * @param int    $post_id  Post ID of the organization.
	 * @return array<array{p2p_id: int, from: int}>
	 */
	private function get_connections( string $p2p_type, int $post_id ): array {
		if ( ! \function_exists( 'p2p_type' ) || false === \p2p_type( $p2p_type ) ) {
			return [];
		}

		$connections = [];

		foreach ( \p2p_get_connections( $p2p_type, [ 'to' => $post_id ] ) as $connection ) {
			if ( ! \is_object( $connection ) || ! \is_numeric( $connection->p2p_id ?? null ) || ! \is_numeric( $connection->p2p_from ?? null ) ) {
				continue;
			}

			$connections[] = [
				'p2p_id' => (int) $connection->p2p_id,
				'from'   => (int) $connection->p2p_from,
			];
		}

		return $connections;
	}

	/**
	 * Get the persons connected to an organization.
	 *
	 * @param int $post_id Post ID of the organization.
	 * @return array<array<string, mixed>>
	 */
	private function get_connected_persons( int $post_id ): array {
		$persons = [];

		foreach ( $this->get_connections( 'orbis_persons_to_organizations', $post_id ) as $connection ) {
			$person = \get_post( $connection['from'] );

			if ( ! $person instanceof WP_Post || 'trash' === $person->post_status || ! \current_user_can( 'read_post', $person->ID ) ) {
				continue;
			}

			$note = \p2p_get_meta( $connection['p2p_id'], 'note', true );

			$persons[] = [
				'post_id'      => $person->ID,
				'display_name' => $person->post_title,
				'note'         => \is_string( $note ) ? $note : '',
				'_links'       => [
					'self' => [
						'href'  => (string) \get_permalink( $person ),
						'title' => \__( 'Orbis page of the person.', 'orbis-organizations' ),
						'type'  => 'text/html',
					],
				],
			];
		}

		return $persons;
	}

	/**
	 * Get the users connected to an organization.
	 *
	 * @param int $post_id Post ID of the organization.
	 * @return array<array{id: int, display_name: string}>
	 */
	private function get_connected_users( int $post_id ): array {
		$users = [];

		foreach ( $this->get_connections( 'orbis_users_to_organizations', $post_id ) as $connection ) {
			$user = \get_userdata( $connection['from'] );

			if ( ! $user instanceof WP_User ) {
				continue;
			}

			$users[] = [
				'id'           => $user->ID,
				'display_name' => $user->display_name,
			];
		}

		return $users;
	}

	/**
	 * Format comment for ability output.
	 *
	 * @param WP_Comment $comment Comment.
	 * @return array<string, mixed>
	 */
	private function format_comment( WP_Comment $comment ): array {
		return [
			'id'       => (int) $comment->comment_ID,
			'date'     => $comment->comment_date,
			'author'   => $comment->comment_author,
			'content'  => $comment->comment_content,
			'approved' => '1' === (string) $comment->comment_approved,
			'_links'   => [
				'self'         => [
					'href'  => \get_comment_link( $comment ),
					'title' => \__( 'Web page of the comment. Show this link to the user so they can open the comment directly.', 'orbis-organizations' ),
					'type'  => 'text/html',
				],
				'organization' => [
					'href'  => (string) \get_permalink( (int) $comment->comment_post_ID ),
					'title' => \__( 'Orbis page of the organization.', 'orbis-organizations' ),
					'type'  => 'text/html',
				],
			],
		];
	}
}
