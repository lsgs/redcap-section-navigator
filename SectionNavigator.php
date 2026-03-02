<?php
/**
 * REDCap External Module: Section Navigator
 * @author Luke Stevens, Murdoch Children's Research Institute
 */
namespace MCRI\SectionNavigator;

use ExternalModules\AbstractExternalModule;

class SectionNavigator extends AbstractExternalModule
{
    public function redcap_data_entry_form($project_id, $record, $instrument, $event_id, $group_id=null, $repeat_instance=1): void {
        $enableOption = $this->getProjectSetting('enable-option');
        $enableAll = (empty($enableOption) || $enableOption!=='default-off');
        $exceptInstruments = $this->getProjectSetting('except-forms') ?? array();
        $exceptThis = in_array($instrument, $exceptInstruments);

        if ($enableAll && $exceptThis) return;
        if (!$enableAll && !$exceptThis) return;

        global $user_rights;
        if (empty($user_rights['role_id'])) {
            $roleId = '';
            $roleUniqueName = '';
        } else {
            $roleId = intval($user_rights['role_id']);
            $projectRoles = \UserRights::getRoles();
            $roleUniqueName = $projectRoles[$roleId]['unique_role_name'];
        }
        echo '<div id="em-section-nav" class="d-none card-text fs12" data-user-role-id="'.$roleId.'" data-user-role-unique-name="'.$roleUniqueName.'"><div id="em-section-nav-title">'.\RCView::tt('design_1358').'</div><ul id="em-section-nav-list"></ul></div>';
        $this->initializeJavascriptModuleObject();
        $this->tt_transferToJavascriptModuleObject()
        ?>
<style type="text/css">
    #em-section-nav { 
        color: #000;
        line-height: 1.25;
        margin: 5px 0 5px 0
    }
    #em-section-nav-title {
        font-weight: bold;
    }
    #em-section-nav-list {
        list-style-type: none;
        text-indent: -1em;
        margin: .5em 0 0 1em;
        padding: 0;
    }
</style>
<script type="text/javascript">
    // EM Section Navigator
    $(function(){
        var module = <?=$this->getJavascriptModuleObjectName()?>;
        module.link_container = $('#em-section-nav');
        module.link_list = $('#em-section-nav-list');
        module.links = [{
            'url': '#',
            'lbl': '&nbsp;&nbsp;&nbsp;&nbsp;<?= $this->escape(\RCView::tt('email_users_67',false)) ?>' // Top
        }];

        module.makeLabel = function(element, index) {
            let label = module.getCleanContent(element);
            label = (label.trim()=='') ? ' - ' : label;
            return ''+(1+index)+': '+label;
        }

        module.getCleanContent = function (element) { 
            // from DesignFields.js getSectionHeaderTextContentCleaned()
            function traverse(node) {
                let text = '';
                node.childNodes.forEach(child => {
                    if (child.nodeType === Node.TEXT_NODE) {
                        text += child.nodeValue;
                    } else if (child.nodeType === Node.ELEMENT_NODE) {
                        text += ' ' + traverse(child);
                    }
                });
                return text;
            }
            return traverse(element).replace(/\s+/g, ' ').trim();
        }

        module.initialise = function() {
            $('#questiontable tr[id$=-sh-tr]').each(function(index, element) {
                const shId = $(element).attr('id');
                const pageUrl = new URL(window.location.href);
                pageUrl.hash = '';

                module.links.push({
                    'url': pageUrl.toString()+'#'+shId,
                    'lbl': module.makeLabel(element, index)
                });
            });
            module.links.forEach(link => {
                module.link_list.append(
                    '<li><a href="'+link.url+'">'+link.lbl+'</a></li>'
                );
            });
            $(module.link_container).appendTo('#formSaveTip').removeClass('d-none');
        };

        module.initialise();
    });
</script>
        <?php
    }
}