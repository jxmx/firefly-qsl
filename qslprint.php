<?php
$row = $rows[0];
if($qsl_qso_verbose_rec){

	$freqband = qso_freqband($row);

	$rst = qso_rst($row);


	$qstring = sprintf("%s %sZ  %s  RST: %s  Mode: %s",
		$row['qsodate'], $row['timeon'], qso_freqband_label($row), $rst, $row['mode']);
	if($qsl_qso_print_operator){
		$qstring .= sprintf("  Oper: %s", $row['operator']);
	}
	if($qsl_qso_print_opercounty){
		$qstring .= sprintf("  QTH: %s", $row['location']);
	}
	$draw->annotation($qsl_horiz_offset, $qsl_vert_offset, $qstring);

} else {

	$draw->annotation($qsl_horiz_offset, $qsl_vert_offset, $row['qsodate']);
	$draw->annotation($qsl_horiz_offset + $qsl_horiz_timeon_offset, $qsl_vert_offset, $row['timeon'] . "Z");

	$freqband = qso_freqband($row);
	$draw->annotation($qsl_horiz_offset + $qsl_horiz_band_offset, $qsl_vert_offset, $freqband);

	$rst = qso_rst($row);

	$draw->annotation($qsl_horiz_offset + $qsl_horiz_rst_offset, $qsl_vert_offset, $rst);
	$draw->annotation($qsl_horiz_offset + $qsl_horiz_mode_offset, $qsl_vert_offset, $row['mode']);

	if($qsl_qso_print_operator){
		$draw->annotation($qsl_horiz_offset + $qsl_horiz_operator_offset, $qsl_vert_offset, $row['operator']);
	}

	if($qsl_qso_print_opercounty){
		$draw->annotation($qsl_horiz_offset + $qsl_horiz_county_offset, $qsl_vert_offset, $row['location']);
	}
}

$image->drawImage($draw);
