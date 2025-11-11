Public Class DateTimePickerControl
    Private Sub DateTimePickerControl_Load(sender As Object, e As EventArgs) Handles MyBase.Load
        TextBoxDateSelectedDisplay.Text = DateTimePicker1.Text
    End Sub

    Private Sub DateTimePicker1_ValueChanged(sender As Object, e As EventArgs) Handles DateTimePicker1.ValueChanged
        TextBoxDateSelectedDisplay.Text = DateTimePicker1.Text
    End Sub
End Class