<?php
/**
 * KPH Widgets for Elementor
 * GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class ELEMENTSKEY_Form_Widget extends \Elementor\Widget_Base {

    public function get_name() {
        return 'elementskey_form';
    }

    public function get_title() {
        return 'Form';
    }

    public function get_icon() {
        return 'eicon-form-horizontal';
    }

    public function get_categories() {
        return [ 'elementskey-elements' ];
    }

    public function get_style_depends() {
        return [ 'elementskey-content-style' ];
    }

    public function get_script_depends() {
        return [ 'elementskey-content-script' ];
    }

    protected function register_controls() {

        $this->start_controls_section(
            'elementskey_form_section',
            [
                'label' => __( 'Form', 'kph-widgets-for-elementor' ),
            ]
        );

        $repeater = new \Elementor\Repeater();

        $repeater->add_control(
            'field_type',
            [
                'label' => __( 'Field Type', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => 'text',
                'options' => [
                    'text' => __( 'Text', 'kph-widgets-for-elementor' ),
                    'email' => __( 'Email', 'kph-widgets-for-elementor' ),
                    'textarea' => __( 'Textarea', 'kph-widgets-for-elementor' ),
                    'select' => __( 'Select', 'kph-widgets-for-elementor' ),
                    'file' => __( 'File Upload', 'kph-widgets-for-elementor' ),
                    'step' => __( 'Step', 'kph-widgets-for-elementor' ),
                ],
            ]
        );

        $repeater->add_control(
            'field_label',
            [
                'label' => __( 'Label', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __( 'Field Label', 'kph-widgets-for-elementor' ),
            ]
        );

        $repeater->add_control(
            'field_name',
            [
                'label' => __( 'Name', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'placeholder' => 'field_name',
                'condition' => [ 'field_type!' => 'step' ],
            ]
        );

        $repeater->add_control(
            'field_options',
            [
                'label' => __( 'Options', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::TEXTAREA,
                'description' => 'Comma separated list of options.',
                'condition' => [ 'field_type' => 'select' ],
            ]
        );

        $repeater->add_control(
            'field_required',
            [
                'label' => __( 'Required', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => '',
                'condition' => [ 'field_type!' => 'step' ],
            ]
        );

        $repeater->add_control( 'condition_enabled', [
            'label' => __( 'Conditional Visibility', 'kph-widgets-for-elementor' ),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'condition' => [ 'field_type!' => 'step' ],
        ] );

        $conditional = [ 'field_type!' => 'step', 'condition_enabled' => 'yes' ];
        $repeater->add_control( 'condition_field', [
            'label' => __( 'Show Based on Field', 'kph-widgets-for-elementor' ),
            'type' => \Elementor\Controls_Manager::TEXT,
            'description' => __( 'Enter the Name of an earlier field, including a field on an earlier step.', 'kph-widgets-for-elementor' ),
            'condition' => $conditional,
        ] );
        $repeater->add_control( 'condition_operator', [
            'label' => __( 'Condition', 'kph-widgets-for-elementor' ),
            'type' => \Elementor\Controls_Manager::SELECT,
            'default' => 'equals',
            'options' => [
                'equals' => __( 'Equals', 'kph-widgets-for-elementor' ),
                'not_equals' => __( 'Does not equal', 'kph-widgets-for-elementor' ),
                'empty' => __( 'Is empty', 'kph-widgets-for-elementor' ),
                'not_empty' => __( 'Is not empty', 'kph-widgets-for-elementor' ),
            ],
            'condition' => $conditional,
        ] );
        $repeater->add_control( 'condition_value', [
            'label' => __( 'Value to Match', 'kph-widgets-for-elementor' ),
            'type' => \Elementor\Controls_Manager::TEXT,
            'condition' => $conditional + [ 'condition_operator' => [ 'equals', 'not_equals' ] ],
        ] );

        $this->add_control(
            'form_fields',
            [
                'label' => __( 'Fields', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::REPEATER,
                'fields' => $repeater->get_controls(),
                'description' => __( 'Add a Step item to start a new group of fields. Use its label as the step title.', 'kph-widgets-for-elementor' ),
                'default' => [
                    [ 'field_type' => 'text', 'field_label' => __( 'Name', 'kph-widgets-for-elementor' ), 'field_name' => 'name', 'field_required' => 'yes' ],
                    [ 'field_type' => 'email', 'field_label' => __( 'Email', 'kph-widgets-for-elementor' ), 'field_name' => 'email', 'field_required' => 'yes' ],
                    [ 'field_type' => 'textarea', 'field_label' => __( 'Message', 'kph-widgets-for-elementor' ), 'field_name' => 'message' ],
                ],
                'title_field' => '{{{ field_label }}}',
            ]
        );

        $this->add_control(
            'submit_label',
            [
                'label' => __( 'Submit Button Label', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __( 'Submit', 'kph-widgets-for-elementor' ),
            ]
        );

        $this->add_control(
            'email_to',
            [
                'label' => __( 'Email To', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => get_option( 'admin_email' ),
                'input_type' => 'email',
            ]
        );

        $this->add_control(
            'email_subject',
            [
                'label' => __( 'Email Subject', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __( 'New Form Submission', 'kph-widgets-for-elementor' ),
            ]
        );

        $this->add_control(
            'success_message',
            [
                'label' => __( 'Success Message', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => 'Thank you! Your message has been sent.',
            ]
        );

        $this->add_control(
            'error_message',
            [
                'label' => __( 'Error Message', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => 'Sorry, your message could not be sent. Please try again.',
            ]
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'elementskey_form_actions',
            [ 'label' => esc_html__( 'After Submit', 'kph-widgets-for-elementor' ) ]
        );

        $this->add_control( 'send_admin_email', [
            'label' => esc_html__( 'Send Notification Email', 'kph-widgets-for-elementor' ),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'default' => 'yes',
        ] );

        $this->add_control( 'collect_submissions', [
            'label' => esc_html__( 'Save to Submissions Inbox', 'kph-widgets-for-elementor' ),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'description' => esc_html__( 'Store submitted fields in WordPress.', 'kph-widgets-for-elementor' ),
        ] );

        $this->add_control( 'form_name', [
            'label' => esc_html__( 'Form Name', 'kph-widgets-for-elementor' ),
            'type' => \Elementor\Controls_Manager::TEXT,
            'default' => esc_html__( 'Contact Form', 'kph-widgets-for-elementor' ),
            'conditions' => [
                'relation' => 'or',
                'terms' => [
                    [ 'name' => 'collect_submissions', 'operator' => '===', 'value' => 'yes' ],
                    [ 'name' => 'send_webhook', 'operator' => '===', 'value' => 'yes' ],
                    [ 'name' => 'elementskey_form_file_upload', 'operator' => '===', 'value' => 'yes' ],
                ],
            ],
        ] );

        $this->add_control( 'send_webhook', [
            'label' => __( 'Send Webhook', 'kph-widgets-for-elementor' ),
            'type' => \Elementor\Controls_Manager::SWITCHER,
        ] );
        $this->add_control( 'webhook_url', [
            'label' => __( 'Webhook URL', 'kph-widgets-for-elementor' ),
            'type' => \Elementor\Controls_Manager::TEXT,
            'input_type' => 'url',
            'label_block' => true,
            'placeholder' => 'https://example.com/webhook',
            'description' => __( 'Receives a JSON POST with the form name and visible submitted fields.', 'kph-widgets-for-elementor' ),
            'condition' => [ 'send_webhook' => 'yes' ],
        ] );

        $this->add_control( 'send_confirmation', [
            'label' => esc_html__( 'Send Visitor Confirmation', 'kph-widgets-for-elementor' ),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'description' => esc_html__( 'Send a confirmation to the first completed Email field.', 'kph-widgets-for-elementor' ),
        ] );

        $this->add_control( 'confirmation_subject', [
            'label' => esc_html__( 'Confirmation Subject', 'kph-widgets-for-elementor' ),
            'type' => \Elementor\Controls_Manager::TEXT,
            'default' => esc_html__( 'We received your message', 'kph-widgets-for-elementor' ),
            'condition' => [ 'send_confirmation' => 'yes' ],
        ] );

        $this->add_control( 'confirmation_message', [
            'label' => esc_html__( 'Confirmation Message', 'kph-widgets-for-elementor' ),
            'type' => \Elementor\Controls_Manager::TEXTAREA,
            'default' => esc_html__( 'Thank you for getting in touch.', 'kph-widgets-for-elementor' ),
            'condition' => [ 'send_confirmation' => 'yes' ],
        ] );

        $this->add_control( 'redirect_url', [
            'label' => esc_html__( 'Thank You URL', 'kph-widgets-for-elementor' ),
            'type' => \Elementor\Controls_Manager::URL,
            'options' => false,
        ] );

        $this->add_control( 'elementskey_form_open_popup', [
            'label' => esc_html__( 'Open Popup After Submit', 'kph-widgets-for-elementor' ),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'default' => 'no',
            'description' => esc_html__( 'Open a KPH Popup after successful form submission.', 'kph-widgets-for-elementor' ),
        ] );

        $this->add_control( 'elementskey_form_popup_target', [
            'label' => esc_html__( 'Popup ID', 'kph-widgets-for-elementor' ),
            'type' => \Elementor\Controls_Manager::NUMBER,
            'min' => 1,
            'step' => 1,
            'description' => esc_html__( 'Use the ID shown in the popup link in Theme Builder. Its display conditions must include this page. A configured redirect takes priority.', 'kph-widgets-for-elementor' ),
            'condition' => [ 'elementskey_form_open_popup' => 'yes' ],
        ] );

        $this->add_control( 'elementskey_form_close_popup', [
            'label' => esc_html__( 'Close Popup After Submit', 'kph-widgets-for-elementor' ),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'default' => 'no',
            'description' => esc_html__( 'Close the KPH Popup that contains this form after a successful submission.', 'kph-widgets-for-elementor' ),
        ] );

        $this->add_control( 'elementskey_form_popup_rule', [
            'label' => esc_html__( 'Popup Rule', 'kph-widgets-for-elementor' ),
            'type' => \Elementor\Controls_Manager::SELECT,
            'default' => '',
            'options' => [
                '' => esc_html__( 'No Rule', 'kph-widgets-for-elementor' ),
                'once_per_visit' => esc_html__( 'Once per Visit', 'kph-widgets-for-elementor' ),
                'once_per_day' => esc_html__( 'Once per Day', 'kph-widgets-for-elementor' ),
                'page_view_threshold' => esc_html__( 'Page View Threshold', 'kph-widgets-for-elementor' ),
                'visitor_source' => esc_html__( 'Visitor Source', 'kph-widgets-for-elementor' ),
            ],
            'description' => esc_html__( 'Limit when this form opens its configured popup.', 'kph-widgets-for-elementor' ),
            'condition' => [ 'elementskey_form_open_popup' => 'yes' ],
        ] );

        $this->add_control( 'elementskey_form_popup_threshold', [
            'label' => esc_html__( 'Threshold', 'kph-widgets-for-elementor' ),
            'type' => \Elementor\Controls_Manager::NUMBER,
            'min' => 1,
            'max' => 1000,
            'default' => 1,
            'description' => esc_html__( 'Number of page views before popup shows (for page view threshold rule).', 'kph-widgets-for-elementor' ),
            'condition' => [ 'elementskey_form_open_popup' => 'yes', 'elementskey_form_popup_rule' => 'page_view_threshold' ],
        ] );

        $this->add_control( 'elementskey_form_popup_visitor_source', [
            'label' => esc_html__( 'Visitor Source', 'kph-widgets-for-elementor' ),
            'type' => \Elementor\Controls_Manager::SELECT,
            'default' => '',
            'options' => [
                '' => esc_html__( 'Any Source', 'kph-widgets-for-elementor' ),
                'organic' => esc_html__( 'Organic Search', 'kph-widgets-for-elementor' ),
                'direct' => esc_html__( 'Direct', 'kph-widgets-for-elementor' ),
                'referral' => esc_html__( 'Referral', 'kph-widgets-for-elementor' ),
                'social' => esc_html__( 'Social', 'kph-widgets-for-elementor' ),
                'paid' => esc_html__( 'Paid Campaign', 'kph-widgets-for-elementor' ),
            ],
            'condition' => [ 'elementskey_form_open_popup' => 'yes', 'elementskey_form_popup_rule' => 'visitor_source' ],
        ] );

        $this->add_control( 'elementskey_form_file_upload', [
            'label' => esc_html__( 'Enable File Upload', 'kph-widgets-for-elementor' ),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'default' => 'no',
            'description' => esc_html__( 'Add a File Upload field to accept files. Submissions containing files are stored privately in the Submissions Inbox.', 'kph-widgets-for-elementor' ),
        ] );

        $this->add_control( 'elementskey_form_allowed_types', [
            'label' => esc_html__( 'Allowed File Types', 'kph-widgets-for-elementor' ),
            'type' => \Elementor\Controls_Manager::TEXT,
            'default' => 'jpg,jpeg,png,pdf',
            'description' => esc_html__( 'Choose from jpg, jpeg, png, gif, webp, pdf and txt, separated by commas.', 'kph-widgets-for-elementor' ),
            'condition' => [ 'elementskey_form_file_upload' => 'yes' ],
        ] );

        $this->add_control( 'elementskey_form_max_file_size', [
            'label' => esc_html__( 'Max File Size (MB)', 'kph-widgets-for-elementor' ),
            'type' => \Elementor\Controls_Manager::NUMBER,
            'min' => 1,
            'max' => 10,
            'default' => 5,
            'description' => esc_html__( 'Maximum size per file. The combined upload limit is 10 MB and your server may set a lower limit.', 'kph-widgets-for-elementor' ),
            'condition' => [ 'elementskey_form_file_upload' => 'yes' ],
        ] );

        $this->add_control( 'elementskey_form_honeypot', [
            'label' => esc_html__( 'Enable Honeypot', 'kph-widgets-for-elementor' ),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'default' => 'yes',
            'description' => esc_html__( 'Add a hidden field to trap spam bots.', 'kph-widgets-for-elementor' ),
        ] );

        $this->add_control( 'elementskey_form_mailchimp', [
            'label' => esc_html__( 'Mailchimp Integration', 'kph-widgets-for-elementor' ),
            'type' => \Elementor\Controls_Manager::SWITCHER,
            'default' => 'no',
            'description' => esc_html__( 'Set your API key in KPH Widgets → Submissions. New contacts receive a confirmation request. Enable the Submissions Inbox to track delivery.', 'kph-widgets-for-elementor' ),
        ] );

        $this->add_control( 'elementskey_form_mailchimp_audience', [
            'label' => esc_html__( 'Mailchimp Audience ID', 'kph-widgets-for-elementor' ),
            'type' => \Elementor\Controls_Manager::TEXT,
            'default' => '',
            'description' => esc_html__( 'Mailchimp Audience ID (e.g. abc123xyz).', 'kph-widgets-for-elementor' ),
            'condition' => [ 'elementskey_form_mailchimp' => 'yes' ],
        ] );

        $this->add_control( 'elementskey_form_mailchimp_mapping', [
            'label' => esc_html__( 'Mailchimp Field Mapping', 'kph-widgets-for-elementor' ),
            'type' => \Elementor\Controls_Manager::TEXTAREA,
            'rows' => 3,
            'placeholder' => 'name=FNAME,email=EMAIL',
            'description' => esc_html__( 'Map form field names to audience merge tags, separated by commas. Use EMAIL to select an email field or leave it unmapped to use the first email field.', 'kph-widgets-for-elementor' ),
            'condition' => [ 'elementskey_form_mailchimp' => 'yes' ],
        ] );

        $this->end_controls_section();

        // Labels Style
        $this->start_controls_section(
            'elementskey_form_label_style',
            [
                'label' => __( 'Labels', 'kph-widgets-for-elementor' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'label_typography',
                'selector' => '{{WRAPPER}} .elementskey-form-label',
            ]
        );

        $this->add_control(
            'label_color',
            [
                'label' => __( 'Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#1f2937',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-form-label' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'label_spacing',
            [
                'label' => __( 'Spacing', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range' => [ 'px' => [ 'min' => 0, 'max' => 20 ] ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-form-label' => 'margin-bottom: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->end_controls_section();

        // Inputs Style
        $this->start_controls_section(
            'elementskey_form_input_style',
            [
                'label' => __( 'Inputs', 'kph-widgets-for-elementor' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'input_typography',
                'selector' => '{{WRAPPER}} .elementskey-form-control',
            ]
        );

        $this->add_control(
            'input_text_color',
            [
                'label' => __( 'Text Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#1f2937',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-form-control' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'input_placeholder_color',
            [
                'label' => __( 'Placeholder Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .elementskey-form-control::placeholder' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'input_bg_color',
            [
                'label' => __( 'Background', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-form-control' => 'background-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'input_border_color',
            [
                'label' => __( 'Border Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#d1d5db',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-form-control' => 'border-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'input_focus_border_color',
            [
                'label' => __( 'Focus Border Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .elementskey-form-control:focus' => 'border-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'input_border_width',
            [
                'label' => __( 'Border Width', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range' => [ 'px' => [ 'min' => 0, 'max' => 10 ] ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-form-control' => 'border-width: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'input_border_radius',
            [
                'label' => __( 'Border Radius', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px' ],
                'default' => [
                    'top' => 6,
                    'right' => 6,
                    'bottom' => 6,
                    'left' => 6,
                    'unit' => 'px',
                ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-form-control' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'input_padding',
            [
                'label' => __( 'Padding', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px' ],
                'default' => [
                    'top' => 12,
                    'right' => 14,
                    'bottom' => 12,
                    'left' => 14,
                    'unit' => 'px',
                ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-form-control' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'field_spacing',
            [
                'label' => __( 'Field Spacing', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range' => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-form-field + .elementskey-form-field' => 'margin-top: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->end_controls_section();

        // Button Style
        $this->start_controls_section(
            'elementskey_form_button_style',
            [
                'label' => __( 'Button', 'kph-widgets-for-elementor' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'button_typography',
                'selector' => '{{WRAPPER}} .elementskey-form-submit',
            ]
        );

        $this->add_control(
            'button_bg_color',
            [
                'label' => __( 'Background', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#4361ee',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-form-submit' => 'background-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'button_hover_bg',
            [
                'label' => __( 'Hover Background', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .elementskey-form-submit:hover' => 'background-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'button_color',
            [
                'label' => __( 'Text Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'default' => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .elementskey-form-submit' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'button_hover_text',
            [
                'label' => __( 'Hover Text Color', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .elementskey-form-submit:hover' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'button_radius',
            [
                'label' => __( 'Border Radius', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px' ],
                'default' => [
                    'top' => 6,
                    'right' => 6,
                    'bottom' => 6,
                    'left' => 6,
                    'unit' => 'px',
                ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-form-submit' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'button_padding',
            [
                'label' => __( 'Padding', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px' ],
                'default' => [
                    'top' => 14,
                    'right' => 28,
                    'bottom' => 14,
                    'left' => 28,
                    'unit' => 'px',
                ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-form-submit' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'button_spacing',
            [
                'label' => __( 'Top Spacing', 'kph-widgets-for-elementor' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range' => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
                'selectors' => [
                    '{{WRAPPER}} .elementskey-form-submit' => 'margin-top: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $steps = \ElementsKey\Framework\Forms\SubmissionHandler::steps( $settings );
        if ( ! $steps ) {
            return;
        }

        $submit_label = ( $settings['submit_label'] ?? '' ) ?: __( 'Submit', 'kph-widgets-for-elementor' );
        $success_msg  = ( $settings['success_message'] ?? '' ) ?: __( 'Thank you! Your message has been sent.', 'kph-widgets-for-elementor' );
        $error_msg    = ( $settings['error_message'] ?? '' ) ?: __( 'Sorry, your message could not be sent. Please try again.', 'kph-widgets-for-elementor' );
        $widget_id    = $this->get_id();
        $document     = \Elementor\Plugin::$instance->documents->get_current();
        $document_id  = $document ? $document->get_main_id() : get_the_ID();
        $multistep    = count( $steps ) > 1;
        $accept = 'yes' === ( $settings['elementskey_form_file_upload'] ?? '' ) ? \ElementsKey\Framework\Forms\Uploads::accept( $settings ) : '';
        foreach ( $steps as $index => &$step ) {
            if ( '' === $step['title'] ) {
                $step['title'] = sprintf( /* translators: %d: step number. */ __( 'Step %d', 'kph-widgets-for-elementor' ), $index + 1 );
            }
        }
        unset( $step );
        ?>
        <form class="elementskey-form" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" enctype="multipart/form-data" data-success="<?php echo esc_attr( $success_msg ); ?>" data-error="<?php echo esc_attr( $error_msg ); ?>" data-sending="<?php esc_attr_e( 'Sending…', 'kph-widgets-for-elementor' ); ?>">
            <input type="hidden" name="action" value="elementskey_form_submit">
            <input type="hidden" name="elementskey_form_document" value="<?php echo esc_attr( $document_id ); ?>">
            <input type="hidden" name="elementskey_form_id" value="<?php echo esc_attr( $widget_id ); ?>">
            <?php if ( 'yes' === ( $settings['elementskey_form_honeypot'] ?? 'yes' ) ) : ?>
                <div hidden aria-hidden="true"><input type="text" name="elementskey_form_company_website" tabindex="-1" autocomplete="off"></div>
            <?php endif; ?>
            <?php if ( $multistep ) : ?>
                <ol class="elementskey-form-progress" aria-label="<?php esc_attr_e( 'Form steps', 'kph-widgets-for-elementor' ); ?>" hidden>
                    <?php foreach ( $steps as $index => $step ) : ?>
                        <li><span aria-hidden="true"><?php echo esc_html( $index + 1 ); ?></span><?php echo esc_html( $step['title'] ); ?></li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
            <?php $field_index = 0; ?>
            <?php foreach ( $steps as $step ) : ?>
                <?php if ( $multistep ) : ?>
                    <fieldset class="elementskey-form-step">
                        <legend tabindex="-1"><?php echo esc_html( $step['title'] ); ?></legend>
                <?php endif; ?>
                <?php foreach ( $step['fields'] as $field ) : ?>
                    <?php $this->render_field( $field, 'elementskey-form-' . $widget_id . '-' . $field_index++, $accept ); ?>
                <?php endforeach; ?>
                <?php if ( $multistep ) : ?>
                    </fieldset>
                <?php endif; ?>
            <?php endforeach; ?>

            <input type="hidden" name="elementskey_form_nonce" value="<?php echo esc_attr( wp_create_nonce( \ElementsKey\Framework\Forms\SubmissionHandler::nonce_action( $document_id, $widget_id ) ) ); ?>">
            <?php do_action( 'elementskey_form_before_submit', $settings ); ?>
            <div class="elementskey-form-message" role="status" aria-live="polite"></div>
            <?php if ( $multistep ) : ?>
                <div class="elementskey-form-nav">
                    <button type="button" data-form-previous hidden><?php esc_html_e( 'Previous', 'kph-widgets-for-elementor' ); ?></button>
                    <button type="button" data-form-next hidden><?php esc_html_e( 'Next', 'kph-widgets-for-elementor' ); ?></button>
            <?php endif; ?>
            <button type="submit" class="elementskey-form-submit"><?php echo esc_html( $submit_label ); ?></button>
            <?php if ( $multistep ) : ?>
                </div>
            <?php endif; ?>
        </form>
        <?php
    }

    private function render_field( array $field, $field_id, $accept ) {
        $type = $field['type'];
        $label = $field['label'];
        $required = $field['required'];
        $condition = $field['condition'];
        $name = 'elementskey_field_' . $field['name'];
        $native_required = $required && ! $condition;
        ?>
        <div class="elementskey-form-field elementskey-form-field-<?php echo esc_attr( $type ); ?>" data-form-field="<?php echo esc_attr( $field['name'] ); ?>"<?php if ( $condition ) : ?> data-form-condition="<?php echo esc_attr( wp_json_encode( $condition ) ); ?>"<?php endif; ?><?php echo $required ? ' data-form-required="yes"' : ''; ?>>
            <?php if ( $label ) : ?>
                <label class="elementskey-form-label" for="<?php echo esc_attr( $field_id ); ?>">
                    <?php echo esc_html( $label ); ?><?php echo $required ? ' *' : ''; ?>
                </label>
            <?php endif; ?>

            <?php if ( 'textarea' === $type ) : ?>
                <textarea class="elementskey-form-control" id="<?php echo esc_attr( $field_id ); ?>" name="<?php echo esc_attr( $name ); ?>" rows="4"<?php echo $native_required ? ' required' : ''; ?>></textarea>
            <?php elseif ( 'select' === $type ) : ?>
                <select class="elementskey-form-control" id="<?php echo esc_attr( $field_id ); ?>" name="<?php echo esc_attr( $name ); ?>"<?php echo $native_required ? ' required' : ''; ?>>
                    <option value=""><?php esc_html_e( 'Select option', 'kph-widgets-for-elementor' ); ?></option>
                    <?php foreach ( $field['options'] as $option ) : ?>
                        <option value="<?php echo esc_attr( $option ); ?>"><?php echo esc_html( $option ); ?></option>
                    <?php endforeach; ?>
                </select>
            <?php else : ?>
                <input class="elementskey-form-control" type="<?php echo esc_attr( $type ); ?>" id="<?php echo esc_attr( $field_id ); ?>" name="<?php echo esc_attr( $name ); ?>"<?php if ( 'file' === $type && $accept ) : ?> accept="<?php echo esc_attr( $accept ); ?>"<?php endif; ?><?php echo $native_required ? ' required' : ''; ?>>
            <?php endif; ?>
            <?php do_action( 'elementskey_form_after_control', $field, $field_id ); ?>
        </div>
        <?php
    }
}
