import React from 'react';
import {Input} from 'antd';

const {TextArea} = Input;

const NotesSection = ({notes, setNotes}) => {
    return (
        <>
            <h2>Notes</h2>
            <TextArea rows={4} value={notes} onChange={(e) => setNotes(e.target.value)}/>
        </>
    );
};

export default NotesSection;
