<?php
/** Parent Portal 5.3.0 (#20, #21): High Performance Wheel and Debate steps. */

t( 'Wheel: not started → ranking → rating → completed', function () {
    eq( MFSD_Parent_Portal_Data::hp_wheel_status( null, false, null )['status'], 'not_started' );
    $a = array( 'opener' => 'Hard work', 'ranking_json' => '', 'status' => 'in_progress' );
    eq( MFSD_Parent_Portal_Data::hp_wheel_status( $a, false, null )['progress_text'], 'Ranking' );
    $a['ranking_json'] = '["c1","c2","c3","c4"]';
    eq( MFSD_Parent_Portal_Data::hp_wheel_status( $a, false, null )['progress_text'], 'Rating their top 4' );
    $a['status'] = 'completed';
    $done = MFSD_Parent_Portal_Data::hp_wheel_status( $a, false, null );
    eq( $done['status'], 'completed' );
    eq( $done['progress_text'], 'Completed' );
} );

t( 'Wheel for a parent: prediction waiting, then their score', function () {
    $a = array( 'opener' => 'x', 'ranking_json' => '["c1"]', 'status' => 'completed' );
    $w = MFSD_Parent_Portal_Data::hp_wheel_status( $a, true, null );
    eq( $w['gated'], true );
    eq( $w['progress_text'], 'Completed · your prediction is waiting' );
    eq( MFSD_Parent_Portal_Data::hp_wheel_status( $a, true, 3 )['progress_text'], 'Completed · you guessed 3 of 4' );
} );

t( 'Debate: debating → choosing their commitment → completed', function () {
    eq( MFSD_Parent_Portal_Data::hp_debate_status( null )['status'], 'not_started' );
    $d = array( 'prompts_json' => json_encode( array( array( 'prompt_key' => 'what' ), array( 'prompt_key' => 'why' ) ) ), 'answers_json' => '{"what":"x"}', 'status' => 'in_progress' );
    eq( MFSD_Parent_Portal_Data::hp_debate_status( $d )['progress_text'], 'Debating (1 of 2)' );
    $d['answers_json'] = '{"what":"x","why":"y"}';
    eq( MFSD_Parent_Portal_Data::hp_debate_status( $d )['progress_text'], 'Choosing their commitment' );
    $d['status'] = 'completed';
    eq( MFSD_Parent_Portal_Data::hp_debate_status( $d )['status'], 'completed' );
} );

t( 'no week numbers in the new steps', function () {
    $txt = json_encode( array( MFSD_Parent_Portal_Data::hp_wheel_status( null, false, null ), MFSD_Parent_Portal_Data::hp_debate_status( null ) ) );
    hasnt( strtolower( $txt ), 'week' );
} );

t( 'Debate for a parent who hasn\'t predicted on the Wheel: gated', function () {
    $d = array( 'prompts_json' => json_encode( array( array( 'prompt_key' => 'what' ) ) ), 'answers_json' => '{}', 'status' => 'in_progress' );
    $g = MFSD_Parent_Portal_Data::hp_debate_status( $d, true, false );
    eq( $g['gated'], true );
    eq( $g['progress_text'], 'Make your prediction on the Wheel to follow the Debate' );
    eq( array_key_exists( 'gated', MFSD_Parent_Portal_Data::hp_debate_status( $d, true, true ) ), false );
} );
