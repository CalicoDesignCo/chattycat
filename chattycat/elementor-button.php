<?php
defined('ABSPATH') || exit;

use Elementor\Controls_Manager as Control;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;

final class CCat_Elementor_Button extends \Elementor\Widget_Base {
    public function get_name() { return 'chattycat-button'; }
    public function get_title() { return 'ChattyCat Button'; }
    public function get_icon() { return 'eicon-comments'; }
    public function get_categories() { return ['general']; }
    public function get_keywords() { return ['chattycat','chat','button','assistant']; }
    protected function is_dynamic_content(): bool { return true; }

    protected function register_controls() {
        $wrap='{{WRAPPER}} .ccat-elementor';
        $btn=$wrap.' button[data-ccat-launch]';
        $this->start_controls_section('launcher_content',['label'=>'ChattyCat Button']);
        $this->add_control('label',['label'=>'Button text','type'=>Control::TEXT,'placeholder'=>ccat_say('launch'),
            'description'=>'Leave blank to use the launcher text from ChattyCat.']);
        $this->add_control('icon_choice',['label'=>'Icon','type'=>Control::ICONS]);
        $this->add_control('icon_side',['label'=>'Icon position','type'=>Control::SELECT,'default'=>'before',
            'options'=>['before'=>'Before text','after'=>'After text']]);
        $this->add_responsive_control('alignment',['label'=>'Alignment','type'=>Control::CHOOSE,'options'=>[
            'flex-start'=>['title'=>'Left','icon'=>'eicon-text-align-left'],
            'center'=>['title'=>'Center','icon'=>'eicon-text-align-center'],
            'flex-end'=>['title'=>'Right','icon'=>'eicon-text-align-right']
        ],'selectors'=>[$wrap=>'justify-content: {{VALUE}};']]);
        $this->add_responsive_control('button_width',['label'=>'Width','type'=>Control::SLIDER,
            'size_units'=>['%','px','em'],'range'=>['%'=>['max'=>100],'px'=>['max'=>1000],'em'=>['max'=>60]],
            'selectors'=>[$btn=>'width: {{SIZE}}{{UNIT}};']]);
        $this->end_controls_section();

        $this->start_controls_section('button_style',['label'=>'Button','tab'=>Control::TAB_STYLE]);
        $this->add_group_control(Group_Control_Typography::get_type(),['name'=>'button_type','selector'=>$btn]);
        foreach(['icon_size'=>['Icon size',$btn.' .ccat-button-icon','font-size'],'icon_gap'=>['Icon spacing',$btn,'gap']] as $id=>[$label,$selector,$prop]){
            $this->add_responsive_control($id,['label'=>$label,'type'=>Control::SLIDER,'size_units'=>['px','em'],
                'selectors'=>[$selector=>$prop.': {{SIZE}}{{UNIT}};']]);
        }
        $this->start_controls_tabs('styles');
        foreach(['normal'=>'','hover'=>':hover','focus'=>':focus'] as $state=>$pseudo){
            $selector=$btn.$pseudo;
            $this->start_controls_tab('style_'.$state,['label'=>ucfirst($state)]);
            foreach(['color'=>'Text and icon','background-color'=>'Background','border-color'=>'Border color'] as $prop=>$label){
                $this->add_control($state.'_'.str_replace('-','_',$prop),['label'=>$label,'type'=>Control::COLOR,
                    'selectors'=>[$selector=>$prop.': {{VALUE}};']]);
            }
            if($state==='focus')$this->add_control('focus_outline',['label'=>'Focus ring','type'=>Control::COLOR,
                'selectors'=>[$selector=> 'outline: 2px solid {{VALUE}}; outline-offset: 3px;']]);
            $this->end_controls_tab();
        }
        $this->end_controls_tabs();
        $this->add_group_control(Group_Control_Border::get_type(),['name'=>'outline_border','selector'=>$btn,'exclude'=>['color']]);
        $this->add_group_control(Group_Control_Box_Shadow::get_type(),['name'=>'shadow','selector'=>$btn]);
        foreach(['border-radius'=>'Corner radius','padding'=>'Padding','margin'=>'Margin'] as $prop=>$label){
            $this->add_responsive_control('button_'.str_replace('-','_',$prop),['label'=>$label,'type'=>Control::DIMENSIONS,
                'size_units'=>['px','%','em','rem'],'selectors'=>[$btn=>$prop.': {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        }
        $this->end_controls_section();
    }

    protected function render() {
        if(isset($_GET['ccat_contact']))return;
        if(!ccat_widget_visible() && !\Elementor\Plugin::$instance->editor->is_edit_mode())return;
        $settings=$this->get_settings_for_display();
        $label=trim((string)($settings['label']??''));
        $after=($settings['icon_side']??'before')==='after';
        $icon=static function()use($settings){
            if(empty($settings['icon_choice']['value']))return;
            echo '<span class="ccat-button-icon" aria-hidden="true">';
            \Elementor\Icons_Manager::render_icon($settings['icon_choice'],['aria-hidden'=>'true']);
            echo '</span>';
        };
        echo '<div class="ccat-elementor"><button type="button" data-ccat-launch aria-haspopup="dialog" aria-controls="ccat-panel" aria-expanded="false">';
        if(!$after)$icon();
        echo '<span>'.esc_html($label!==''?$label:ccat_say('launch')).'</span>';
        if($after)$icon();
        echo '</button></div>';
    }
}
