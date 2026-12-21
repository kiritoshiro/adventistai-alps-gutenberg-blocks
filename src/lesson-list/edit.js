import { __ } from '@wordpress/i18n';
import { PanelBody, SelectControl, TextControl, ToggleControl } from '@wordpress/components';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import ServerSideRender from '@wordpress/server-side-render';
import metadata from './block.json';

const domain = 'alps-gutenberg-blocks';
const fieldProps = { __nextHasNoMarginBottom: true, __next40pxDefaultSize: true };

export default function LessonListEdit( { attributes, setAttributes } ) {
  const set = ( key ) => ( value ) => setAttributes( { [ key ]: value } );
  return (
    <div { ...useBlockProps() }>
      <InspectorControls>
        <PanelBody title={ __( 'Pamokos', domain ) }>
          <TextControl { ...fieldProps } label={ __( 'Ketvirčio kategorija', domain ) }
            help={ __( 'Kategorijos ID arba trumpasis pavadinimas (slug), pvz. 92.', domain ) }
            value={ attributes.category } onChange={ set( 'category' ) } />
          <TextControl { ...fieldProps } label={ __( 'Antraštė', domain ) }
            help={ __( 'Nebūtina. Tuščia – antraštės nėra.', domain ) }
            value={ attributes.heading } onChange={ set( 'heading' ) } />
          <SelectControl { ...fieldProps } label={ __( 'Išdėstymas', domain ) } value={ attributes.layout }
            options={ [
              { label: __( 'Šios savaitės pamoka viršuje (su vaizdo įrašu)', domain ), value: 'hero' },
              { label: __( 'Vaizdo įrašas kortelės kairėje', domain ), value: 'media' },
              { label: __( 'Vaizdo įrašas kortelės dešinėje', domain ), value: 'side' },
            ] }
            onChange={ set( 'layout' ) } />
          { 'media' === attributes.layout && (
            <SelectControl { ...fieldProps } label={ __( 'Kai vaizdo įrašo nėra', domain ) } value={ attributes.placeholder }
              help={ __( 'Viršelis – puslapio „Featured image“.', domain ) }
              options={ [
                { label: __( 'Viršelis su pamokos numeriu', domain ), value: 'cover' },
                { label: __( 'Numeris temos spalvos fone', domain ), value: 'color' },
                { label: __( 'Nieko', domain ), value: 'none' },
              ] }
              onChange={ set( 'placeholder' ) } />
          ) }
          <ToggleControl { ...fieldProps } label={ __( 'Rodyti įžangą', domain ) } checked={ attributes.showIntro } onChange={ set( 'showIntro' ) } />
          <ToggleControl { ...fieldProps } label={ __( 'Rodyti skaitinius', domain ) } checked={ attributes.showReadings } onChange={ set( 'showReadings' ) } />
          <ToggleControl { ...fieldProps } label={ __( 'Rodyti įsimintiną eilutę', domain ) } checked={ attributes.showVerse } onChange={ set( 'showVerse' ) } />
          <ToggleControl { ...fieldProps } label={ __( 'Rodyti vaizdo įrašus', domain ) }
            help={ __( 'YouTube vaizdo įrašas iš pamokos įrašo įterpimo bloko.', domain ) }
            checked={ attributes.showVideos } onChange={ set( 'showVideos' ) } />
          <ToggleControl { ...fieldProps } label={ __( 'Rodyti suplanuotas pamokas', domain ) }
            help={ __( 'Dar nepaskelbtos pamokos rodomos be nuorodos.', domain ) }
            checked={ attributes.showUpcoming } onChange={ set( 'showUpcoming' ) } />
        </PanelBody>
      </InspectorControls>
      <ServerSideRender block={ metadata.name } attributes={ attributes } />
    </div>
  );
}
